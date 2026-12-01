<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\Team;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

/**
 * Servicio de generación de PDFs para acuerdos.
 *
 * Genera un PDF a partir de la vista pdf.agreement, fusiona adjuntos PDF existentes
 * usando pdftk, y lo registra como ActivityAttachment.
 */
class AgreementPdfService
{
    /**
     * Genera un documento PDF a partir de una actividad de tipo 'agreement' y lo adjunta como ActivityAttachment.
     *
     * Convierte términos y observaciones de Markdown a HTML, enriquece firmas con nombres de usuarios,
     * genera el PDF base, lo fusiona con adjuntos PDF existentes (si los hay) mediante pdftk,
     * actualiza metadata con la página de firmas y registra el archivo como attachment.
     *
     * @param  Activity  $activity
     * @param  Team  $team
     * @return ActivityAttachment|null
     */
    public function generateAndAttach(Activity $activity, Team $team): ?ActivityAttachment
    {
        if ($activity->type !== 'agreement') {
            return null;
        }

        // 0. Modo PDF(s) adjunto(s): firmar directamente el/los archivo(s) subido(s) sin generar PDF de texto
        $meta = $activity->metadata ?? [];
        if (($meta['signature_source'] ?? 'generated') === 'attachments' && !empty($meta['source_attachment_ids'])) {
            return $this->prepareAttachedPdfForAgreement($activity, $team, $meta['source_attachment_ids']);
        }

        // 1. Preparar el contenido convirtiendo Markdown a HTML
        $terms = $activity->metadata['terms'] ?? $activity->description;
        $htmlContent = $terms 
            ? (string) str($terms)->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) 
            : '';

        $observationsHtml = $activity->observations 
            ? (string) str($activity->observations)->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) 
            : '';

        // 2. Construir datos de firmantes con estado real
        $meta             = $activity->metadata ?? [];
        $memberSignatures = $meta['member_signatures'] ?? [];
        $guests           = $meta['guests'] ?? [];

        // Enriquecer member_signatures con nombre de usuario si falta
        if (!empty($memberSignatures)) {
            $usersById = $activity->assignedTo->keyBy('id');
            foreach ($memberSignatures as &$ms) {
                if (empty($ms['name']) && isset($usersById[$ms['user_id']])) {
                    $ms['name']  = $usersById[$ms['user_id']]->name;
                    $ms['email'] = $usersById[$ms['user_id']]->email ?? '';
                }
            }
            unset($ms);
        }

        // 3. Cargar la vista y generar el PDF
        $pdf = Pdf::loadView('pdf.agreement', [
            'activity'         => $activity,
            'team'             => $team,
            'content'          => $htmlContent,
            'observations'     => $observationsHtml,
            'members'          => $activity->assignedTo->pluck('name')->toArray(),
            'memberSignatures' => $memberSignatures,
            'guests'           => $guests,
        ]);

        $pdf->setPaper('A4', 'portrait');
        $pdf->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true]);

        // 3. Crear el archivo base
        $fileName = 'Acuerdo_' . date('Ymd_Hi') . '_' . Str::slug($activity->title) . '.pdf';
        $directory = "activities/{$activity->id}";
        
        if (!Storage::disk('local')->exists($directory)) {
            Storage::disk('local')->makeDirectory($directory);
        }

        $filePath = "{$directory}/{$fileName}";
        
        // --- LÓGICA DE FUSIÓN CON ADJUNTOS ---
        $tempBase = tempnam(sys_get_temp_dir(), 'base_pdf');
        file_put_contents($tempBase, $pdf->output());

        // Obtener el número de páginas del documento base (donde estarán los cajetines de firma)
        $pageCountOutput = shell_exec("pdftk " . escapeshellarg($tempBase) . " dump_data | grep NumberOfPages");
        $signaturePage = -1;
        if (preg_match('/NumberOfPages: (\d+)/', $pageCountOutput, $matches)) {
            $signaturePage = (int) $matches[1];
        }

        // Buscar otros adjuntos PDF que no sean acuerdos o recibos generados
        $pdfAttachments = $activity->attachments()
            ->where('mime_type', 'application/pdf')
            ->where('file_name', 'not like', 'Acuerdo_%')
            ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
            ->orderBy('created_at', 'asc')
            ->get();

        if ($pdfAttachments->isNotEmpty()) {
            $filesToMerge = [$tempBase];
            $tempFiles = [];
            foreach ($pdfAttachments as $att) {
                if (Storage::disk($att->disk)->exists($att->file_path)) {
                    $attContent = Storage::disk($att->disk)->get($att->file_path);
                    $tempAtt = tempnam(sys_get_temp_dir(), 'att_pdf');
                    file_put_contents($tempAtt, $attContent);
                    $filesToMerge[] = $tempAtt;
                    $tempFiles[] = $tempAtt;
                }
            }

            if (count($filesToMerge) > 1) {
                $tempMerged = tempnam(sys_get_temp_dir(), 'merged_pdf');
                $cmd = "pdftk ";
                foreach ($filesToMerge as $f) {
                    $cmd .= escapeshellarg($f) . " ";
                }
                $cmd .= "cat output " . escapeshellarg($tempMerged);
                
                shell_exec($cmd);

                if (file_exists($tempMerged) && filesize($tempMerged) > 0) {
                    Storage::disk('local')->put($filePath, file_get_contents($tempMerged));
                } else {
                    Storage::disk('local')->put($filePath, file_get_contents($tempBase));
                }
                @unlink($tempMerged);
            } else {
                Storage::disk('local')->put($filePath, file_get_contents($tempBase));
            }
            
            foreach ($tempFiles as $tf) {
                @unlink($tf);
            }
        } else {
            Storage::disk('local')->put($filePath, file_get_contents($tempBase));
        }
        @unlink($tempBase);

        // Actualizar el meta con la página de firmas
        if ($signaturePage > 0) {
            $meta = $activity->metadata ?? [];
            $meta['signature_page'] = $signaturePage;
            $activity->updateQuietly(['metadata' => $meta]);
        }
        // --- FIN LÓGICA DE FUSIÓN ---

        // 4. Registrarlo como un attachment
        $attachment = ActivityAttachment::create([
            'activity_id'    => $activity->id,
            'uploaded_by_id' => auth()->id() ?? $activity->created_by_id,
            'file_name'      => $fileName,
            'file_path'      => $filePath,
            'disk'           => 'local',
            'mime_type'      => 'application/pdf',
            'file_size'      => Storage::disk('local')->size($filePath),
        ]);

        return $attachment;
    }

    /**
     * Prepara directamente uno o varios adjuntos (PDF local, Google Drive u OnlyOffice)
     * como documento de firma del acuerdo, sin generar documento alguno desde texto.
     *
     * @param  array<int>  $attachmentIds
     */
    protected function prepareAttachedPdfForAgreement(Activity $activity, Team $team, array $attachmentIds): ?ActivityAttachment
    {
        $signableSvc = app(SignableAttachmentService::class);
        $selectedModels = $signableSvc->resolveSelectedModels($activity, $attachmentIds);

        if ($selectedModels->isEmpty()) {
            return null;
        }

        $built = $signableSvc->buildPdfFromAttachments($selectedModels, auth()->user() ?? $activity->creator, $team->id);
        if (!$built || empty($built['content'])) {
            return null;
        }

        $directory = "activities/{$activity->id}";
        if (!Storage::disk('local')->exists($directory)) {
            Storage::disk('local')->makeDirectory($directory);
        }

        $fileName = 'Acuerdo_' . date('Ymd_Hi') . '_' . Str::slug($activity->title) . '.pdf';
        $filePath = "{$directory}/{$fileName}";
        Storage::disk('local')->put($filePath, $built['content']);

        $meta = $activity->metadata ?? [];
        $meta['signature_page'] = -1;
        $meta['source_attachments_info'] = $built['sources'];
        $activity->updateQuietly(['metadata' => $meta]);

        return ActivityAttachment::create([
            'activity_id'    => $activity->id,
            'uploaded_by_id' => auth()->id() ?? $activity->created_by_id,
            'file_name'      => $fileName,
            'file_path'      => $filePath,
            'disk'           => 'local',
            'mime_type'      => 'application/pdf',
            'file_size'      => Storage::disk('local')->size($filePath),
            'label'          => 'Documento a Firmar (Acuerdo #' . $activity->id . ')',
        ]);
    }

    /**
     * Estampa el sello CSV/QR sobre el PDF adjunto del acuerdo (cuando se firma internamente sin AutoFirma).
     */
    public function stampCsvOnAttachedPdf(Activity $activity, Team $team, string $signerName): ?ActivityAttachment
    {
        $attachment = $activity->attachments()
            ->where('mime_type', 'application/pdf')
            ->where('file_name', 'like', '%Acuerdo_%')
            ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
            ->latest()
            ->first();

        if (!$attachment) {
            $attachment = $this->generateAndAttach($activity, $team);
        }

        if (!$attachment || !Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            return null;
        }

        $csv = $this->ensureAgreementCsv($activity);
        $verifyUrl = route('teams.activities.show', [$team, $activity]);

        $pdfContent = Storage::disk($attachment->disk)->get($attachment->file_path);
        $stampedBinary = app(PdfStampingService::class)->stampPdf($pdfContent, $signerName, $csv, $verifyUrl);

        $directory = "activities/{$activity->id}/signed";
        if (!Storage::disk('local')->exists($directory)) {
            Storage::disk('local')->makeDirectory($directory);
        }

        $fileName = now()->format('Y-m-d-H-i-s') . '-Acuerdo_' . Str::slug($activity->title) . '.pdf';
        $filePath = "{$directory}/{$fileName}";
        Storage::disk('local')->put($filePath, $stampedBinary);

        // Limpiar versiones firmadas previas
        $oldSigned = $activity->attachments()
            ->where('file_path', 'like', "activities/{$activity->id}/signed/%")
            ->get();
        foreach ($oldSigned as $old) {
            Storage::disk($old->disk)->delete($old->file_path);
            $old->delete();
        }

        return ActivityAttachment::create([
            'activity_id'    => $activity->id,
            'uploaded_by_id' => auth()->id() ?? $activity->created_by_id,
            'file_name'      => $fileName,
            'file_path'      => $filePath,
            'disk'           => 'local',
            'mime_type'      => 'application/pdf',
            'file_size'      => strlen($stampedBinary),
            'label'          => 'Documento Firmado (Acuerdo #' . $activity->id . ')',
        ]);
    }

    /**
     * Genera o actualiza el Recibo Oficial de Firma del Acuerdo con CSV, QR y huella SHA-256 real.
     */
    public function generateReceiptDocument(Activity $activity, Team $team): ?ActivityAttachment
    {
        if ($activity->type !== 'agreement') {
            return null;
        }

        $activity->refresh();
        $meta = $activity->metadata ?? [];
        $csv = $this->ensureAgreementCsv($activity);

        // Localizar el último PDF del acuerdo (priorizando el firmado)
        $signedAttachment = $activity->attachments()
            ->where('mime_type', 'application/pdf')
            ->where('file_name', 'like', '%Acuerdo_%')
            ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
            ->latest()
            ->first();

        $signedDocHash = hash('sha256', 'AGREEMENT:' . $activity->id);
        $signedDocName = $signedAttachment?->file_name ?? 'Acuerdo.pdf';
        $signedDocSize = $signedAttachment?->file_size ?? 0;

        if ($signedAttachment && Storage::disk($signedAttachment->disk)->exists($signedAttachment->file_path)) {
            $binary = Storage::disk($signedAttachment->disk)->get($signedAttachment->file_path);
            $signedDocHash = hash('sha256', $binary);
            $signedDocSize = strlen($binary);
        }

        // Consolidar lista completa de firmantes (internos + externos)
        $allSigners = [];
        $usersById = $activity->assignedTo->keyBy('id');
        foreach ($meta['member_signatures'] ?? [] as $ms) {
            $u = $usersById[$ms['user_id'] ?? 0] ?? \App\Models\User::find($ms['user_id'] ?? 0);
            $allSigners[] = [
                'name'      => $ms['name'] ?? $u?->name ?? 'Miembro del equipo',
                'email'     => $ms['email'] ?? $u?->email ?? '',
                'scope'     => 'Interno',
                'signed_at' => $ms['signed_at'] ?? null,
            ];
        }
        foreach ($meta['guests'] ?? [] as $guest) {
            $allSigners[] = [
                'name'      => $guest['name'] ?? 'Firmante externo',
                'email'     => $guest['email'] ?? '',
                'scope'     => 'Externo',
                'signed_at' => $guest['signed_at'] ?? null,
            ];
        }

        $verifyUrl = route('teams.activities.show', [$team, $activity]);
        $qrSvg = base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::size(180)->errorCorrection('M')->margin(0)->generate($verifyUrl));

        $pdf = Pdf::loadView('pdf.agreement-receipt', [
            'activity'              => $activity,
            'team'                  => $team,
            'csv'                   => $csv,
            'qrSvg'                 => $qrSvg,
            'signedDocHash'         => $signedDocHash,
            'signedDocName'         => $signedDocName,
            'signedDocSize'         => $signedDocSize,
            'signatureSource'       => $meta['signature_source'] ?? 'generated',
            'sourceAttachmentsInfo' => $meta['source_attachments_info'] ?? [],
            'allSigners'            => $allSigners,
        ]);

        $pdf->setPaper('A4', 'portrait');
        $pdf->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true]);
        $receiptBinary = $pdf->output();

        $directory = "activities/{$activity->id}";
        if (!Storage::disk('local')->exists($directory)) {
            Storage::disk('local')->makeDirectory($directory);
        }

        $fileName = 'Recibo_Firma_Acuerdo_' . $activity->id . '_' . Str::slug($activity->title) . '.pdf';
        $filePath = "{$directory}/{$fileName}";
        Storage::disk('local')->put($filePath, $receiptBinary);

        $meta = $activity->metadata ?? [];
        $meta['receipt_document_path'] = $filePath;
        $activity->updateQuietly(['metadata' => $meta]);

        $label = 'Recibo Oficial de Firma (Acuerdo #' . $activity->id . ')';
        $existing = $activity->attachments()
            ->where(function ($q) use ($filePath, $label) {
                $q->where('file_path', $filePath)->orWhere('label', $label);
            })
            ->first();

        if ($existing) {
            $existing->update([
                'file_name' => $fileName,
                'file_path' => $filePath,
                'disk'      => 'local',
                'mime_type' => 'application/pdf',
                'file_size' => strlen($receiptBinary),
                'label'     => $label,
            ]);
            return $existing;
        }

        return ActivityAttachment::create([
            'activity_id'    => $activity->id,
            'uploaded_by_id' => auth()->id() ?? $activity->created_by_id,
            'file_name'      => $fileName,
            'file_path'      => $filePath,
            'disk'           => 'local',
            'mime_type'      => 'application/pdf',
            'file_size'      => strlen($receiptBinary),
            'label'          => $label,
        ]);
    }

    /**
     * Garantiza y devuelve el CSV único de un acuerdo.
     */
    public function ensureAgreementCsv(Activity $activity): string
    {
        $meta = $activity->metadata ?? [];
        if (!empty($meta['agreement_csv'])) {
            return (string) $meta['agreement_csv'];
        }

        $csv = 'CSV-ACU-' . strtoupper(Str::random(4)) . '-' . sprintf('%06d', $activity->id) . '-' . strtoupper(Str::random(4));
        $meta['agreement_csv'] = $csv;
        $activity->updateQuietly(['metadata' => $meta]);

        return $csv;
    }
}
