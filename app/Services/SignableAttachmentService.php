<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\Expediente;
use App\Models\TaskAttachment;
use App\Models\Team;
use App\Models\User;
use App\Services\Google\GoogleDriveService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;

/**
 * Servicio unificado para listar, resolver, convertir y combinar adjuntos firmables
 * (PDF locales, documentos de Google Drive y archivos de OnlyOffice/Office)
 * tanto para Circuitos de Tramitación como para Acuerdos.
 */
class SignableAttachmentService
{
    public const OFFICE_EXTENSIONS = ['docx', 'doc', 'odt', 'rtf', 'xlsx', 'xls', 'ods', 'pptx', 'ppt', 'odp'];

    public const SYSTEM_GENERATED_PREFIXES = [
        'Acuerdo_',
        'Documento_',
        'Recibo_Tramitacion_',
        'Recibo_Firma_Acuerdo_',
    ];

    /**
     * Devuelve los adjuntos susceptibles de firmarse como PDF para una Actividad o Expediente,
     * excluyendo los documentos generados automáticamente por circuitos o acuerdos.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listSignableAttachments(Model $owner): Collection
    {
        $rawAttachments = collect();

        if ($owner instanceof Activity) {
            $rawAttachments = $owner->attachments()
                ->orderBy('created_at', 'desc')
                ->get();
        } elseif ($owner instanceof Expediente) {
            $rawAttachments = TaskAttachment::where('attachable_type', Expediente::class)
                ->where('attachable_id', $owner->id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return $rawAttachments
            ->filter(fn($att) => $this->isSignableAttachment($att))
            ->map(function ($att) {
                $origin = $this->detectOrigin($att);
                $bytes = (int) ($att->file_size ?? 0);
                $sizeHuman = $bytes < 1024
                    ? "{$bytes} B"
                    : ($bytes < 1048576 ? round($bytes / 1024, 1) . ' KB' : round($bytes / 1048576, 1) . ' MB');

                return [
                    'id'           => (int) $att->id,
                    'model_class'  => get_class($att),
                    'file_name'    => (string) ($att->file_name ?? 'archivo.pdf'),
                    'label'        => (string) ($att->label ?? ''),
                    'mime_type'    => (string) ($att->mime_type ?? $att->file_type ?? ''),
                    'disk'         => (string) ($att->disk ?? $att->storage_provider ?? 'local'),
                    'origin'       => $origin,
                    'origin_label' => match ($origin) {
                        'google_drive' => 'Google Drive',
                        'onlyoffice'   => 'OnlyOffice / Office',
                        default        => 'PDF Local',
                    },
                    'size_human'   => $sizeHuman,
                    'created_at'   => $att->created_at?->format('d/m/Y H:i') ?? '',
                ];
            })
            ->values();
    }

    /**
     * Comprueba si un adjunto es elegible para ser firmado (PDF, Google Drive PDF/Docs o archivo Office/OnlyOffice).
     */
    public function isSignableAttachment(Model $attachment): bool
    {
        $fileName = (string) ($attachment->file_name ?? '');
        $filePath = (string) ($attachment->file_path ?? '');
        $mime = strtolower((string) ($attachment->mime_type ?? $attachment->file_type ?? ''));
        $disk = strtolower((string) ($attachment->disk ?? $attachment->storage_provider ?? 'local'));

        // Excluir documentos generados automáticamente por el propio sistema de firmas/circuitos
        if (str_contains($filePath, '/signed/') || str_starts_with($filePath, 'circuits/')) {
            return false;
        }
        foreach (self::SYSTEM_GENERATED_PREFIXES as $prefix) {
            if (str_starts_with($fileName, $prefix) || str_contains($fileName, '-' . $prefix)) {
                return false;
            }
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // 1. PDF directo (local, public o Google Drive)
        if ($mime === 'application/pdf' || $ext === 'pdf') {
            return true;
        }

        // 2. Documentos de Office / OnlyOffice convertibles a PDF
        if (in_array($ext, self::OFFICE_EXTENSIONS, true)) {
            return true;
        }
        if (
            str_contains($mime, 'wordprocessingml')
            || str_contains($mime, 'spreadsheetml')
            || str_contains($mime, 'presentationml')
            || str_contains($mime, 'opendocument')
            || str_contains($mime, 'msword')
            || str_contains($mime, 'ms-excel')
            || str_contains($mime, 'ms-powerpoint')
        ) {
            return true;
        }

        // 3. Google Docs / Sheets / Slides vinculados desde Google Drive
        if ($disk === 'google_drive' && (
            str_starts_with($mime, 'application/vnd.google-apps.document')
            || str_starts_with($mime, 'application/vnd.google-apps.spreadsheet')
            || str_starts_with($mime, 'application/vnd.google-apps.presentation')
            || str_starts_with($mime, 'application/vnd.google-apps.drawing')
            || str_contains($filePath, 'drive.google.com')
            || str_contains($filePath, 'docs.google.com')
        )) {
            return true;
        }

        return false;
    }

    /**
     * Identifica el origen del adjunto para etiquetado UI y trazabilidad.
     */
    public function detectOrigin(Model $attachment): string
    {
        $disk = strtolower((string) ($attachment->disk ?? $attachment->storage_provider ?? 'local'));
        $fileName = (string) ($attachment->file_name ?? '');
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($disk === 'google_drive') {
            return 'google_drive';
        }

        if (in_array($ext, self::OFFICE_EXTENSIONS, true)) {
            return 'onlyoffice';
        }

        return 'local_pdf';
    }

    /**
     * Obtiene los modelos de adjuntos correspondientes a los IDs seleccionados en un Activity o Expediente,
     * preservando el orden proporcionado.
     *
     * @param  array<int>  $attachmentIds
     * @return Collection<int, Model>
     */
    public function resolveSelectedModels(Model $owner, array $attachmentIds): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $attachmentIds))));
        if (empty($ids)) {
            return collect();
        }

        $query = null;
        if ($owner instanceof Activity) {
            $query = $owner->attachments()->whereIn('id', $ids)->get();
        } elseif ($owner instanceof Expediente) {
            $query = TaskAttachment::where('attachable_type', Expediente::class)
                ->where('attachable_id', $owner->id)
                ->whereIn('id', $ids)
                ->get();
        }

        if (!$query) {
            return collect();
        }

        $byId = $query->keyBy('id');
        $ordered = collect();
        foreach ($ids as $id) {
            if ($byId->has($id) && $this->isSignableAttachment($byId->get($id))) {
                $ordered->push($byId->get($id));
            }
        }

        return $ordered;
    }

    /**
     * Resuelve un único adjunto (local PDF, OnlyOffice/Office o Google Drive) a su contenido binario PDF.
     */
    public function resolveAttachmentAsPdfBinary(Model $attachment, ?User $actingUser = null, ?int $teamId = null): ?string
    {
        $disk = strtolower((string) ($attachment->disk ?? $attachment->storage_provider ?? 'local'));
        $filePath = (string) ($attachment->file_path ?? '');
        $fileName = (string) ($attachment->file_name ?? 'documento.pdf');
        $mime = strtolower((string) ($attachment->mime_type ?? $attachment->file_type ?? ''));
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // 1. Google Drive
        if ($disk === 'google_drive') {
            $driveService = app(GoogleDriveService::class);
            $fileId = $driveService->extractFileIdFromUrl($filePath);
            if (!$fileId) {
                Log::warning("[SignableAttachment] No se pudo extraer el ID de Google Drive para adjunto #{$attachment->id}");
                return null;
            }

            // Intentar con el usuario actual, el uploader o el creador del equipo
            $candidateUsers = collect([
                $actingUser,
                $attachment->uploadedBy ?? ($attachment->user ?? null),
                $teamId ? Team::find($teamId)?->creator : null,
            ])->filter()->unique('id');

            foreach ($candidateUsers as $candidate) {
                $result = $driveService->downloadFileAsPdf($candidate, $fileId, $teamId);
                if ($result && !empty($result['content'])) {
                    return $result['content'];
                }
            }

            Log::warning("[SignableAttachment] No se pudo descargar desde Google Drive el adjunto #{$attachment->id} (fileId={$fileId})");
            return null;
        }

        // 2. Disco local o public
        $binary = null;
        $disksToTry = array_values(array_unique([$disk, 'local', 'public']));
        foreach ($disksToTry as $tryDisk) {
            if (!in_array($tryDisk, ['local', 'public'], true)) {
                continue;
            }
            if (Storage::disk($tryDisk)->exists($filePath)) {
                $binary = Storage::disk($tryDisk)->get($filePath);
                break;
            }
        }

        if ($binary === null || $binary === '') {
            Log::warning("[SignableAttachment] Archivo físico no encontrado para adjunto #{$attachment->id} ({$disk}:{$filePath})");
            return null;
        }

        // 2a. Ya es PDF
        if ($mime === 'application/pdf' || $ext === 'pdf' || str_starts_with($binary, '%PDF')) {
            return $binary;
        }

        // 2b. Archivo OnlyOffice / Office -> convertir a PDF vía LibreOffice headless
        if (in_array($ext, self::OFFICE_EXTENSIONS, true) || str_contains($mime, 'officedocument') || str_contains($mime, 'opendocument')) {
            $convertExt = $ext ?: 'docx';
            return $this->convertOfficeBinaryToPdf($binary, $convertExt);
        }

        return null;
    }

    /**
     * Convierte un archivo binario de Office/OnlyOffice (.docx, .xlsx, .pptx, .odt...) a PDF usando LibreOffice headless.
     */
    public function convertOfficeBinaryToPdf(string $binary, string $extension): ?string
    {
        $soffice = trim((string) shell_exec('which soffice 2>/dev/null'));
        if ($soffice === '') {
            $soffice = trim((string) shell_exec('which libreoffice 2>/dev/null'));
        }
        if ($soffice === '') {
            Log::error('[SignableAttachment] LibreOffice (soffice) no está disponible para convertir archivos OnlyOffice a PDF.');
            return null;
        }

        $workDir = sys_get_temp_dir() . '/mtx_lo_' . Str::random(12);
        $profileDir = $workDir . '/profile';
        @mkdir($profileDir, 0700, true);

        $inputFile = $workDir . '/source.' . preg_replace('/[^a-z0-9]/i', '', $extension);
        $expectedPdf = $workDir . '/source.pdf';

        try {
            file_put_contents($inputFile, $binary);

            $cmd = sprintf(
                'HOME=%s %s --headless --nologo --nofirststartwizard -env:UserInstallation=file://%s --convert-to pdf --outdir %s %s 2>&1',
                escapeshellarg($workDir),
                escapeshellarg($soffice),
                $profileDir,
                escapeshellarg($workDir),
                escapeshellarg($inputFile)
            );

            $output = shell_exec($cmd);

            if (file_exists($expectedPdf) && filesize($expectedPdf) > 0) {
                $pdfBytes = file_get_contents($expectedPdf);
                if (is_string($pdfBytes) && str_starts_with($pdfBytes, '%PDF')) {
                    return $pdfBytes;
                }
            }

            Log::error("[SignableAttachment] LibreOffice falló al convertir a PDF: {$output}");
            return null;
        } finally {
            $this->deleteDirectory($workDir);
        }
    }

    /**
     * Construye un único PDF firmable a partir de 1 o varios adjuntos seleccionados.
     * - Si hay 1 solo PDF: devuelve el binario exacto (sin generar documento nuevo ni alterar páginas).
     * - Si hay varios PDFs: los concatena en orden exacto mediante pdftk.
     *
     * @param  iterable<int, Model>  $attachments
     * @return array{content: string, sources: array<int, array<string, mixed>>}|null
     */
    public function buildPdfFromAttachments(iterable $attachments, ?User $actingUser = null, ?int $teamId = null): ?array
    {
        $resolvedFiles = [];
        $sourcesInfo = [];
        $tempFiles = [];

        try {
            foreach ($attachments as $att) {
                $pdfBinary = $this->resolveAttachmentAsPdfBinary($att, $actingUser, $teamId);
                if (!$pdfBinary || !str_starts_with($pdfBinary, '%PDF')) {
                    continue;
                }

                $tmpPath = tempnam(sys_get_temp_dir(), 'mtx_sign_src_') . '.pdf';
                file_put_contents($tmpPath, $pdfBinary);
                $tempFiles[] = $tmpPath;
                $resolvedFiles[] = $tmpPath;

                $sourcesInfo[] = [
                    'id'           => (int) $att->id,
                    'file_name'    => (string) ($att->file_name ?? 'documento.pdf'),
                    'origin'       => $this->detectOrigin($att),
                    'sha256'       => hash('sha256', $pdfBinary),
                    'size'         => strlen($pdfBinary),
                ];
            }

            if (empty($resolvedFiles)) {
                return null;
            }

            // Un único PDF: devolver intacto sin alterar
            if (count($resolvedFiles) === 1) {
                return [
                    'content' => file_get_contents($resolvedFiles[0]),
                    'sources' => $sourcesInfo,
                ];
            }

            // Varios PDFs: combinar con pdftk
            $mergedPath = tempnam(sys_get_temp_dir(), 'mtx_sign_merged_') . '.pdf';
            $tempFiles[] = $mergedPath;

            $cmd = 'pdftk ';
            foreach ($resolvedFiles as $f) {
                $cmd .= escapeshellarg($f) . ' ';
            }
            $cmd .= 'cat output ' . escapeshellarg($mergedPath) . ' 2>&1';

            $out = shell_exec($cmd);
            if (!file_exists($mergedPath) || filesize($mergedPath) === 0) {
                Log::error("[SignableAttachment] pdftk falló al unir múltiples PDFs: {$out}");
                // Fallback seguro: devolver el primero
                return [
                    'content' => file_get_contents($resolvedFiles[0]),
                    'sources' => [$sourcesInfo[0]],
                ];
            }

            return [
                'content' => file_get_contents($mergedPath),
                'sources' => $sourcesInfo,
            ];
        } finally {
            foreach ($tempFiles as $tf) {
                @unlink($tf);
            }
        }
    }

    /**
     * Calcula coordenadas seguras y sin solapamientos en la última página (-1)
     * para estampar firmas visibles PAdES (AutoFirma) sobre cualquier PDF subido.
     *
     * Devuelve medidas en puntos PDF (1 mm ≈ 2.83465 pt), origen inferior-izquierdo.
     */
    public function detectOptimalSignatureCoordinates(string $absolutePdfPath, int $existingSignaturesCount = 0): array
    {
        $pageWidthPt = 595.28;  // A4 portrait por defecto
        $pageHeightPt = 841.89;

        if (file_exists($absolutePdfPath)) {
            try {
                $fpdi = new Fpdi();
                $pageCount = $fpdi->setSourceFile($absolutePdfPath);
                if ($pageCount > 0) {
                    $tpl = $fpdi->importPage($pageCount);
                    $size = $fpdi->getTemplateSize($tpl);
                    // FPDI devuelve mm por defecto -> convertir a puntos PDF
                    $pageWidthPt = ($size['width'] ?? 210) * 2.83465;
                    $pageHeightPt = ($size['height'] ?? 297) * 2.83465;
                }
            } catch (\Throwable $e) {
                // Fallback a pdftk dump_data si el PDF usa compresión >= 1.5 no soportada por FPDI free
                $dump = shell_exec('pdftk ' . escapeshellarg($absolutePdfPath) . ' dump_data 2>/dev/null');
                if ($dump && preg_match_all('/PageMediaDimensions:\s*([\d.]+)\s+([\d.]+)/', $dump, $m) && !empty($m[1])) {
                    $lastIdx = count($m[1]) - 1;
                    $pageWidthPt = (float) $m[1][$lastIdx];
                    $pageHeightPt = (float) $m[2][$lastIdx];
                }
            }
        }

        // Rejilla limpia de 2 columnas en la zona inferior de la última página
        $marginX = 36;
        $gapX = 16;
        $usableWidth = max(220, $pageWidthPt - ($marginX * 2) - $gapX);
        $boxWidth = min(250, (int) floor($usableWidth / 2));
        $boxHeight = 58;
        $gapY = 10;

        $col = $existingSignaturesCount % 2;
        $row = intdiv($existingSignaturesCount, 2);

        $startX = (int) round($marginX + ($col * ($boxWidth + $gapX)));
        $endX = $startX + $boxWidth;

        $yStart = 20 + ($row * ($boxHeight + $gapY));
        $yEnd = $yStart + $boxHeight;

        // Protección por si hay muchas firmas: no salir de la altura de la página
        if ($yEnd > ($pageHeightPt - 30)) {
            $yStart = 20;
            $yEnd = 20 + $boxHeight;
        }

        return [
            'startX' => $startX,
            'endX'   => $endX,
            'yStart' => (int) $yStart,
            'yEnd'   => (int) $yEnd,
            'page'   => -1,
        ];
    }

    /**
     * Elimina recursivamente un directorio temporal.
     */
    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = @scandir($dir);
        if (!$items) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
