<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Compone un único documento PDF a partir de un PDF base (Justificación de Dieta o Dossier)
 * añadiendo opcionalmente anexos ordenados de:
 *  - Tickets y justificantes de gasto (imágenes y archivos PDF completos)
 *  - Documentos acreditativos: actas, certificados, títulos/diplomas (imágenes y archivos PDF completos)
 */
class AllowancePdfComposer
{
    /**
     * @param  string  $basePdfBytes  Bytes del PDF principal generado con DomPDF.
     * @param  array<int, array{section: string, allowance_title: string, label: string, type_label: ?string, amount: ?float, is_image: bool, is_pdf: bool, disk: string, file_path: string, mime_type: ?string}>  $items
     * @return string  Bytes del PDF final fusionado.
     */
    public function appendAttachments(string $basePdfBytes, array $items): string
    {
        if (empty($items)) {
            return $basePdfBytes;
        }

        $tmpDir = sys_get_temp_dir() . '/sientia_allowance_pdf_' . Str::uuid()->toString();
        @mkdir($tmpDir, 0750, true);

        try {
            $parts = [];
            $basePath = $tmpDir . '/000_base.pdf';
            file_put_contents($basePath, $basePdfBytes);
            $parts[] = $basePath;

            $seq = 1;
            $grouped = [
                'receipt'       => array_values(array_filter($items, fn($i) => ($i['section'] ?? '') === 'receipt')),
                'accreditation' => array_values(array_filter($items, fn($i) => ($i['section'] ?? '') === 'accreditation')),
            ];

            $sectionMeta = [
                'receipt' => [
                    'badge' => 'ANEXO DE JUSTIFICANTES DE GASTO',
                    'title' => 'Tickets, Facturas y Justificantes de Gasto',
                    'accent' => '#b45309',
                    'bg' => '#fffbeb',
                ],
                'accreditation' => [
                    'badge' => 'ANEXO DE DOCUMENTOS ACREDITATIVOS',
                    'title' => 'Actas, Certificados y Títulos Acreditativos',
                    'accent' => '#0369a1',
                    'bg' => '#f0f9ff',
                ],
            ];

            foreach (['receipt', 'accreditation'] as $sectionKey) {
                $sectionItems = $grouped[$sectionKey];
                if (empty($sectionItems)) {
                    continue;
                }

                $imageItems = [];
                $pdfItems = [];

                foreach ($sectionItems as $item) {
                    $disk = $item['disk'] ?? 'local';
                    $path = $item['file_path'] ?? '';
                    if ($disk === 'google_drive' || $path === '' || !Storage::disk($disk)->exists($path)) {
                        continue;
                    }

                    if (!empty($item['is_image'])) {
                        $raw = Storage::disk($disk)->get($path);
                        $mime = $item['mime_type'] ?: 'image/jpeg';
                        $imageItems[] = [
                            'allowance_title' => $item['allowance_title'] ?? '',
                            'label'           => $item['label'] ?? 'Adjunto',
                            'type_label'      => $item['type_label'] ?? null,
                            'amount'          => $item['amount'] ?? null,
                            'data_uri'        => 'data:' . $mime . ';base64,' . base64_encode($raw),
                        ];
                    } elseif (!empty($item['is_pdf'])) {
                        $pdfItems[] = [
                            'allowance_title' => $item['allowance_title'] ?? '',
                            'label'           => $item['label'] ?? 'Documento PDF',
                            'type_label'      => $item['type_label'] ?? null,
                            'amount'          => $item['amount'] ?? null,
                            'abs_path'        => Storage::disk($disk)->path($path),
                        ];
                    }
                }

                // 1) Imágenes de esta sección en páginas limpias DomPDF
                if (!empty($imageItems)) {
                    $annexPdf = Pdf::loadView('pdf.allowance-annex-images', [
                        'section' => $sectionMeta[$sectionKey],
                        'images'  => $imageItems,
                        'pdfList' => [],
                    ])->setPaper('a4', 'portrait')->output();

                    $imgPdfPath = sprintf('%s/%03d_%s_images.pdf', $tmpDir, $seq++, $sectionKey);
                    file_put_contents($imgPdfPath, $annexPdf);
                    $parts[] = $imgPdfPath;
                }

                // 2) Archivos PDF completos de esta sección (copiados y verificados antes de fusionar)
                if (!empty($pdfItems)) {
                    // Si no había imágenes, añadimos una carátula/índice limpia para identificar los PDFs que siguen
                    if (empty($imageItems)) {
                        $coverPdf = Pdf::loadView('pdf.allowance-annex-images', [
                            'section' => $sectionMeta[$sectionKey],
                            'images'  => [],
                            'pdfList' => $pdfItems,
                        ])->setPaper('a4', 'portrait')->output();

                        $coverPath = sprintf('%s/%03d_%s_cover.pdf', $tmpDir, $seq++, $sectionKey);
                        file_put_contents($coverPath, $coverPdf);
                        $parts[] = $coverPath;
                    }

                    foreach ($pdfItems as $pdfItem) {
                        if (!is_readable($pdfItem['abs_path'])) {
                            continue;
                        }
                        $copyPath = sprintf('%s/%03d_%s_doc.pdf', $tmpDir, $seq++, $sectionKey);
                        copy($pdfItem['abs_path'], $copyPath);
                        if ($this->isMergeablePdf($copyPath)) {
                            $parts[] = $copyPath;
                        } else {
                            Log::warning('AllowancePdfComposer: PDF omitido por estar protegido o dañado', [
                                'label' => $pdfItem['label'],
                            ]);
                        }
                    }
                }
            }

            if (count($parts) === 1) {
                return $basePdfBytes;
            }

            $mergedPath = $tmpDir . '/merged_final.pdf';
            if ($this->mergePdfFiles($parts, $mergedPath) && is_file($mergedPath) && filesize($mergedPath) > 0) {
                return (string) file_get_contents($mergedPath);
            }

            Log::error('AllowancePdfComposer: no se pudieron fusionar los PDFs, devolviendo PDF base.');
            return $basePdfBytes;
        } finally {
            $this->cleanupDir($tmpDir);
        }
    }

    /**
     * Comprueba rápidamente si un PDF es legible/fusionable (descarta corruptos o cifrados sin clave).
     */
    protected function isMergeablePdf(string $filePath): bool
    {
        $header = @file_get_contents($filePath, false, null, 0, 8);
        if (!is_string($header) || !str_starts_with($header, '%PDF-')) {
            return false;
        }

        if ($this->commandExists('qpdf')) {
            $check = new Process(['qpdf', '--check', $filePath]);
            $check->setTimeout(10);
            $check->run();
            // qpdf exit code 0 = ok, 3 = warnings (still mergeable), 2 = errors/encrypted
            return in_array($check->getExitCode(), [0, 3], true);
        }

        return true;
    }

    /**
     * Fusiona múltiples archivos PDF en uno solo usando qpdf -> pdfunite -> gs.
     */
    protected function mergePdfFiles(array $inputFiles, string $outputFile): bool
    {
        // 1. qpdf (el más robusto con PDFs modernos y firmas electrónicas)
        if ($this->commandExists('qpdf')) {
            $cmd = array_merge(['qpdf', '--empty', '--pages'], $inputFiles, ['--', $outputFile]);
            $proc = new Process($cmd);
            $proc->setTimeout(30);
            $proc->run();
            if (in_array($proc->getExitCode(), [0, 3], true) && is_file($outputFile) && filesize($outputFile) > 0) {
                return true;
            }
        }

        // 2. pdfunite (poppler-utils)
        if ($this->commandExists('pdfunite')) {
            $cmd = array_merge(['pdfunite'], $inputFiles, [$outputFile]);
            $proc = new Process($cmd);
            $proc->setTimeout(30);
            $proc->run();
            if ($proc->isSuccessful() && is_file($outputFile) && filesize($outputFile) > 0) {
                return true;
            }
        }

        // 3. Ghostscript
        if ($this->commandExists('gs')) {
            $cmd = array_merge(
                ['gs', '-dBATCH', '-dNOPAUSE', '-q', '-sDEVICE=pdfwrite', '-sOutputFile=' . $outputFile],
                $inputFiles
            );
            $proc = new Process($cmd);
            $proc->setTimeout(45);
            $proc->run();
            if ($proc->isSuccessful() && is_file($outputFile) && filesize($outputFile) > 0) {
                return true;
            }
        }

        return false;
    }

    protected function commandExists(string $binary): bool
    {
        $proc = new Process(['which', $binary]);
        $proc->run();
        return $proc->isSuccessful() && trim($proc->getOutput()) !== '';
    }

    protected function cleanupDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            @unlink($dir . '/' . $entry);
        }
        @rmdir($dir);
    }
}
