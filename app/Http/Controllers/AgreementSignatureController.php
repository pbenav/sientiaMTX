<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Team;
use App\Services\AgreementPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class AgreementSignatureController extends Controller
{
    /**
     * Muestra el portal de firma para un miembro INTERNO autenticado.
     * No requiere URL firmada: el usuario ya está autenticado.
     */
    public function showInternal(Request $request, Team $team, Activity $activity)
    {
        if ($activity->type !== 'agreement') {
            abort(404, 'Documento no encontrado o no válido para firma.');
        }

        $user = auth()->user();
        $meta = $activity->metadata ?? [];
        $memberSignatures = $meta['member_signatures'] ?? [];

        // Verificar que el usuario está en la lista de firmantes internos
        $signerEntry = collect($memberSignatures)->first(fn($s) => (int)($s['user_id'] ?? 0) === $user->id);

        if (!$signerEntry) {
            abort(403, 'No estás incluido como firmante de este acuerdo.');
        }

        if (!empty($signerEntry['signed_at'])) {
            return redirect()->route('teams.activities.show', [$team, $activity])
                ->with('info', 'Ya has firmado este acuerdo.');
        }

        // Obtener o generar el PDF (solo los generados o firmados, que contienen 'Acuerdo_', excluyendo recibos)
        $attachment = $activity->attachments()
                               ->where('mime_type', 'application/pdf')
                               ->where('file_name', 'like', '%Acuerdo_%')
                               ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
                               ->latest()
                               ->first();

        if (!$attachment) {
            $pdfService = app(AgreementPdfService::class);
            $attachment = $pdfService->generateAndAttach($activity, $team);
        }

        $sigCoords = $this->resolveSignatureCoordinates($activity, $attachment, $user->email);

        return view('agreements.signature.show', [
            'team'        => $team,
            'activity'    => $activity,
            'attachment'  => $attachment,
            'signerEmail' => $user->email,
            'isInternal'  => true,
            'sigCoords'   => $sigCoords,
        ]);
    }

    /**
     * Muestra la vista pública de firma para un invitado externo.
     * Utiliza Signed Routes para verificar la autenticidad sin login.
     */
    public function show(Request $request, Team $team, Activity $activity)
    {
        // 1. Validar que la URL está firmada válidamente.
        // Hacemos una validación manual y flexible para soportar entornos con proxies (HTTP vs HTTPS)
        // y para soportar enlaces antiguos generados con absolute=true.
        $isValid = $request->hasValidSignature() || $request->hasValidSignature(false);

        if (!$isValid) {
            // Comprobar si forzando la validación en HTTPS pasa (por si el proxy eliminó X-Forwarded-Proto)
            $originalRequestUrl = $request->fullUrl();
            if (str_starts_with($originalRequestUrl, 'http://')) {
                $httpsUrl = str_replace('http://', 'https://', $originalRequestUrl);
                $request->server->set('HTTPS', 'on');
                $request->server->set('SERVER_PORT', 443);
                $isValid = $request->hasValidSignature();
                // Restaurar
                $request->server->set('HTTPS', 'off');
                $request->server->set('SERVER_PORT', 80);
            }
        }

        if (!$isValid) {
            abort(403, 'Enlace no válido o caducado.');
        }

        // 2. Verificar que la actividad es de tipo 'agreement'
        if ($activity->type !== 'agreement') {
            abort(404, 'Documento no encontrado o no válido para firma.');
        }

        // 3. Obtener el email del firmante desde los parámetros de la URL
        $signerEmail = $request->query('email');
        if (!$signerEmail) {
            abort(403, 'Falta el identificador del firmante.');
        }

        // 4. Buscar el PDF base o el último PDF firmado (excluyendo recibos). Si no existe, generarlo.
        $attachment = $activity->attachments()
                               ->where('mime_type', 'application/pdf')
                               ->where('file_name', 'like', '%Acuerdo_%')
                               ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
                               ->latest()
                               ->first();
        
        // Si no hay attachment, lo podemos auto-generar (aunque lo ideal es que ya estuviese generado)
        if (!$attachment) {
            $pdfService = app(AgreementPdfService::class);
            $attachment = $pdfService->generateAndAttach($activity, $team);
        }

        $sigCoords = $this->resolveSignatureCoordinates($activity, $attachment, $user->email);

        // Retornar la vista de firma
        return view('agreements.signature.show', [
            'team'        => $team,
            'activity'    => $activity,
            'attachment'  => $attachment,
            'signerEmail' => $signerEmail,
            'sigCoords'   => $sigCoords,
        ]);
    }

    /**
     * Procesa el resultado de la firma de Autofirma (recepción del PDF firmado).
     */
    public function processSignature(Request $request, Team $team, Activity $activity)
    {
        $request->validate([
            'signed_file' => 'required|file',
            'signer_email' => 'required|email'
        ]);

        $file = $request->file('signed_file');
        if (strtolower($file->getClientOriginalExtension()) !== 'pdf' && $file->getClientMimeType() !== 'application/pdf') {
            return response()->json(['message' => 'El archivo debe ser un PDF.'], 422);
        }
        
        // 3. Guardar el nuevo attachment (versión firmada)
        $path = $file->store("activities/{$activity->id}/signed", 'local');

        \Illuminate\Support\Facades\DB::transaction(function () use ($activity, $request, $path, $file) {
            // Eliminar versiones previas de archivos firmados (mantener solo el último)
            $oldSignedAttachments = $activity->attachments()
                ->where('file_path', 'like', "activities/{$activity->id}/signed/%")
                ->get();
                
            foreach ($oldSignedAttachments as $oldAttachment) {
                \Illuminate\Support\Facades\Storage::disk($oldAttachment->disk)->delete($oldAttachment->file_path);
                $oldAttachment->delete();
            }

            // Crear el nuevo adjunto
            $activity->attachments()->create([
                'uploaded_by_id' => $activity->created_by_id, // Atribuido al creador original
                'file_name'      => now()->format('Y-m-d-H-i-s') . '-Acuerdo_' . str()->slug($activity->title) . '.pdf',
                'file_path'      => $path,
                'disk'           => 'local',
                'mime_type'      => 'application/pdf',
                'file_size'      => $file->getSize(),
            ]);

            $lockedActivity = Activity::lockForUpdate()->find($activity->id);
            $meta = $lockedActivity->metadata ?? [];
            $meta['signatures'][] = [
                'email' => $request->signer_email,
                'signed_at' => now()->format('Y-m-d H:i:s'),
            ];
            
            // Actualizar a guests también si existía
            if (isset($meta['guests'])) {
                foreach ($meta['guests'] as &$guest) {
                    if ($guest['email'] === $request->signer_email) {
                        $guest['signed_at'] = now()->format('Y-m-d H:i:s');
                    }
                }
            }

            // Actualizar a member_signatures si corresponde a un miembro interno
            if (isset($meta['member_signatures'])) {
                foreach ($meta['member_signatures'] as &$sig) {
                    $u = \App\Models\User::find($sig['user_id']);
                    if ($u && $u->email === $request->signer_email) {
                        $sig['signed_at'] = now()->format('Y-m-d H:i:s');
                    }
                }
            }
            
            $lockedActivity->updateQuietly(['metadata' => $meta]);
        });

        // Generar o actualizar el Recibo Oficial de Firma del Acuerdo con CSV y huella SHA-256 real
        try {
            app(AgreementPdfService::class)->generateReceiptDocument($activity->fresh(), $team);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Error generating receipt for agreement {$activity->id}: " . $e->getMessage());
        }

        $redirect = route('agreements.signature.success');
        if (auth()->check()) {
            $redirect = route('teams.activities.show', [$team, $activity]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Documento firmado correctamente.',
            'redirect' => $redirect
        ]);
    }

    /**
     * Sirve el documento PDF de forma segura bajo una URL firmada.
     */
    public function download(Request $request, Team $team, Activity $activity)
    {
        if ($activity->type !== 'agreement') {
            abort(404, 'Documento no encontrado.');
        }

        $isValid = $request->hasValidSignature() || $request->hasValidSignature(false);
        if (!$isValid) {
            $originalRequestUrl = $request->fullUrl();
            if (str_starts_with($originalRequestUrl, 'http://')) {
                $request->server->set('HTTPS', 'on');
                $request->server->set('SERVER_PORT', 443);
                $isValid = $request->hasValidSignature();
                $request->server->set('HTTPS', 'off');
                $request->server->set('SERVER_PORT', 80);
            }
        }

        if (!$isValid) {
            abort(403, 'Enlace no válido o caducado.');
        }

        $attachment = $activity->attachments()
                               ->where('mime_type', 'application/pdf')
                               ->where('file_name', 'like', '%Acuerdo_%')
                               ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
                               ->latest()
                               ->first();

        if (!$attachment || !\Illuminate\Support\Facades\Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            abort(404, 'Archivo físico no encontrado.');
        }

        return \Illuminate\Support\Facades\Storage::disk($attachment->disk)->response(
            $attachment->file_path,
            $attachment->file_name,
            [
                'Content-Disposition' => 'inline; filename="' . addslashes($attachment->file_name) . '"'
            ]
        );
    }

    /**
     * Reenvía el email de invitación de firma a un invitado específico.
     * Regenera una nueva URL firmada usando el host real de la petición,
     * evitando que el enlace apunte a APP_URL (que puede ser localhost).
     */
    public function resendInvitation(Request $request, Team $team, Activity $activity)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        if ($activity->type !== 'agreement') {
            return response()->json(['error' => 'Actividad no válida.'], 422);
        }

        $guestEmail = $request->email;
        $meta       = $activity->metadata ?? [];
        $guests     = $meta['guests'] ?? [];

        $guest = collect($guests)->firstWhere('email', $guestEmail);

        if (!$guest || empty($guest['email'])) {
            return response()->json(['error' => 'Firmante no encontrado.'], 404);
        }

        if (!empty($guest['signed_at'])) {
            return response()->json(['error' => 'Este firmante ya ha completado la firma.'], 422);
        }

        // Forzar app.url al host real de la request para que URL::temporarySignedRoute
        // genere un enlace accesible (no apuntando a localhost del .env).
        $originalAppUrl = config('app.url');
        config(['app.url' => $request->getSchemeAndHttpHost()]);
        URL::forceRootUrl($request->getSchemeAndHttpHost());

        try {
            // Envío síncrono (sin cola) para evitar que la URL se genere
            // en un contexto diferente donde app.url vuelva a ser el del .env.
            Mail::to($guestEmail)->send(
                new \App\Mail\AgreementSignatureMail(
                    $activity,
                    $guest['name'] ?? 'Firmante',
                    auth()->user(),
                    null,
                    $guestEmail
                )
            );
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to resend agreement invitation to {$guestEmail}: " . $e->getMessage());
            return response()->json(['error' => 'No se pudo enviar el email. Inténtalo de nuevo.'], 500);
        } finally {
            // Restaurar siempre el valor original, pase lo que pase.
            config(['app.url' => $originalAppUrl]);
            URL::forceRootUrl($originalAppUrl);
        }

        return response()->json(['success' => true, 'message' => 'Invitación reenviada correctamente a ' . $guestEmail . '.']);
    }

    /**
     * Firma el acuerdo como miembro interno autenticado.
     * No necesita URL firmada: el usuario ya está autenticado y asignado.
     */
    public function signAsInternalMember(Request $request, Team $team, Activity $activity)
    {
        if ($activity->type !== 'agreement') {
            return response()->json(['error' => 'Actividad no válida.'], 422);
        }

        $user = auth()->user();

        return \Illuminate\Support\Facades\DB::transaction(function () use ($activity, $team, $user) {
            $lockedActivity = Activity::lockForUpdate()->find($activity->id);
            $meta = $lockedActivity->metadata ?? [];
            $memberSignatures = $meta['member_signatures'] ?? [];

            // Verificar que el usuario está en la lista de firmantes internos
            $index = collect($memberSignatures)->search(fn($s) => (int)($s['user_id'] ?? 0) === $user->id);

            if ($index === false) {
                return response()->json(['error' => 'No estás incluido como firmante de este acuerdo.'], 403);
            }

            if (!empty($memberSignatures[$index]['signed_at'])) {
                return response()->json(['error' => 'Ya has firmado este acuerdo.'], 422);
            }

            $memberSignatures[$index]['signed_at'] = now()->format('Y-m-d H:i:s');
            $meta['member_signatures'] = $memberSignatures;
            $lockedActivity->updateQuietly(['metadata' => $meta]);

            $pdfService = app(\App\Services\AgreementPdfService::class);

            if (($meta['signature_source'] ?? 'generated') === 'attachments' && !empty($meta['source_attachment_ids'])) {
                // Modo PDF adjunto: estampar el sello CSV/QR sobre el propio PDF adjunto sin generar documento de texto
                $pdfService->stampCsvOnAttachedPdf($lockedActivity, $team, $user->name);
            } else {
                // Eliminar los PDFs base anteriores generados automáticamente (no los adjuntos subidos por usuarios ni los firmados externamente)
                $oldBaseAttachments = $lockedActivity->attachments()
                    ->where('mime_type', 'application/pdf')
                    ->where('file_name', 'like', 'Acuerdo_%')
                    ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
                    ->where('file_path', 'not like', '%/signed/%')
                    ->get();
                    
                foreach ($oldBaseAttachments as $old) {
                    \Illuminate\Support\Facades\Storage::disk($old->disk)->delete($old->file_path);
                    $old->delete();
                }

                // Regenerar el PDF con la nueva firma
                $pdfService->generateAndAttach($lockedActivity, $team);
            }

            // Generar o actualizar el Recibo Oficial de Firma del Acuerdo
            try {
                $pdfService->generateReceiptDocument($lockedActivity->fresh(), $team);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Error generating receipt for agreement {$lockedActivity->id}: " . $e->getMessage());
            }

            return response()->json([
                'success'   => true,
                'message'   => 'Has firmado el acuerdo correctamente.',
                'signed_at' => $memberSignatures[$index]['signed_at'],
            ]);
        });
    }

    /**
     * Actualiza qué miembros asignados a un acuerdo deben firmarlo.
     * Nunca elimina firmantes que ya hayan registrado su firma.
     */
    public function updateSigners(Request $request, Team $team, Activity $activity)
    {
        if ($activity->team_id !== $team->id || $activity->type !== 'agreement') {
            abort(404);
        }

        if (auth()->user()->cannot('update', $activity)) {
            abort(403, 'No tienes permiso para modificar los firmantes de este acuerdo.');
        }

        $validated = $request->validate([
            'signer_user_ids'   => 'nullable|array',
            'signer_user_ids.*' => 'integer',
        ]);

        $activity->load(['assignedTo', 'assignedGroups.users']);
        $assignedUsers = $activity->assignedTo;
        foreach ($activity->assignedGroups as $group) {
            $assignedUsers = $assignedUsers->merge($group->users);
        }
        $assignedUsers = $assignedUsers->unique('id')->values();
        $assignedUserIdList = $assignedUsers->pluck('id')->map(fn($id) => (int) $id)->all();

        $requestedSignerIds = array_values(array_intersect(
            array_map('intval', $validated['signer_user_ids'] ?? []),
            $assignedUserIdList
        ));

        $meta = $activity->metadata ?? [];
        $currentSignatures = $meta['member_signatures'] ?? [];

        // Conservar firmantes que ya firmaron y los que siguen seleccionados
        $updatedSignatures = [];
        $keptIds = [];
        foreach ($currentSignatures as $sig) {
            $uid = (int) ($sig['user_id'] ?? 0);
            $alreadySigned = !empty($sig['signed_at']);
            if ($alreadySigned || in_array($uid, $requestedSignerIds, true)) {
                $updatedSignatures[] = $sig;
                $keptIds[] = $uid;
            }
        }

        // Añadir y notificar a los nuevos firmantes seleccionados
        $addedCount = 0;
        foreach ($assignedUsers as $user) {
            $uid = (int) $user->id;
            if (!in_array($uid, $requestedSignerIds, true) || in_array($uid, $keptIds, true)) {
                continue;
            }

            $updatedSignatures[] = [
                'user_id'     => $uid,
                'name'        => $user->name,
                'signed_at'   => null,
                'notified_at' => now()->format('Y-m-d H:i:s'),
            ];
            $keptIds[] = $uid;
            $addedCount++;

            try {
                $user->notify(new \App\Notifications\SignatureRequestedNotification($activity, auth()->user()));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Failed to send SignatureRequestedNotification to user {$uid}: " . $e->getMessage());
            }
        }

        $meta['signer_selection_configured'] = true;
        $meta['signer_user_ids'] = array_values(array_unique($keptIds));
        $meta['member_signatures'] = array_values($updatedSignatures);

        $activity->updateQuietly(['metadata' => $meta]);

        $msg = 'Lista de firmantes internos actualizada correctamente.';
        if ($addedCount > 0) {
            $msg .= " Se ha notificado a {$addedCount} nuevo(s) firmante(s).";
        }

        return back()->with('success', $msg);
    }

    /**
     * Configura si el acuerdo se firma sobre los términos redactados o directamente sobre PDF(s) adjunto(s).
     */
    public function updateSignatureSource(Request $request, Team $team, Activity $activity)
    {
        if ($activity->team_id !== $team->id || $activity->type !== 'agreement') {
            abort(404);
        }

        if (auth()->user()->cannot('update', $activity)) {
            abort(403, 'No tienes permiso para modificar este acuerdo.');
        }

        $meta = $activity->metadata ?? [];
        $hasMemberSig = collect($meta['member_signatures'] ?? [])->contains(fn($s) => !empty($s['signed_at']));
        $hasGuestSig  = collect($meta['guests'] ?? [])->contains(fn($g) => !empty($g['signed_at']));

        if ($hasMemberSig || $hasGuestSig) {
            return back()->with('warning', 'El acuerdo ya tiene firmas registradas y no se puede cambiar el documento objeto de firma.');
        }

        $request->validate([
            'signature_source'        => 'required|in:generated,attachments',
            'source_attachment_ids'   => 'nullable|array',
            'source_attachment_ids.*' => 'integer',
        ]);

        $source = $request->input('signature_source');

        if ($source === 'attachments') {
            $signableSvc = app(\App\Services\SignableAttachmentService::class);
            $validModels = $signableSvc->resolveSelectedModels($activity, $request->input('source_attachment_ids', []));

            if ($validModels->isEmpty()) {
                return back()->with('warning', 'Debes seleccionar al menos un archivo adjunto (PDF, Google Drive u OnlyOffice) para firmar.');
            }

            $meta['signature_source'] = 'attachments';
            $meta['source_attachment_ids'] = $validModels->pluck('id')->map(fn($v) => (int) $v)->values()->all();
            $meta['source_attachments_info'] = $validModels->map(fn($att) => [
                'id'        => (int) $att->id,
                'file_name' => (string) ($att->file_name ?? 'documento.pdf'),
                'origin'    => $signableSvc->detectOrigin($att),
            ])->values()->all();
        } else {
            $meta['signature_source'] = 'generated';
            $meta['source_attachment_ids'] = [];
            unset($meta['source_attachments_info']);
        }

        $activity->updateQuietly(['metadata' => $meta]);

        // Limpiar cualquier borrador de PDF base generado anteriormente para que se regenere con el nuevo origen
        $oldDrafts = $activity->attachments()
            ->where('mime_type', 'application/pdf')
            ->where('file_name', 'like', 'Acuerdo_%')
            ->where('file_name', 'not like', 'Recibo_Firma_Acuerdo_%')
            ->where('file_path', 'not like', '%/signed/%')
            ->get();

        foreach ($oldDrafts as $old) {
            \Illuminate\Support\Facades\Storage::disk($old->disk)->delete($old->file_path);
            $old->delete();
        }

        return back()->with('success', $source === 'attachments'
            ? 'Configurado correctamente: se firmarán directamente los PDF(s) adjunto(s) seleccionados.'
            : 'Configurado correctamente: se generará el PDF a partir de los Términos del Acuerdo.');
    }

    /**
     * Descarga o visualiza el Recibo Oficial de Firma del Acuerdo (CSV + SHA-256).
     */
    public function downloadReceipt(Request $request, Team $team, Activity $activity)
    {
        if ($activity->team_id !== $team->id || $activity->type !== 'agreement') {
            abort(404);
        }

        if (auth()->user()->cannot('view', $activity)) {
            abort(403);
        }

        $pdfService = app(AgreementPdfService::class);
        $receiptAttachment = $pdfService->generateReceiptDocument($activity, $team);

        if (!$receiptAttachment || !\Illuminate\Support\Facades\Storage::disk($receiptAttachment->disk)->exists($receiptAttachment->file_path)) {
            abort(404, 'No se pudo generar el recibo oficial de firma.');
        }

        $disposition = $request->query('download') ? 'attachment' : 'inline';

        return \Illuminate\Support\Facades\Storage::disk($receiptAttachment->disk)->response(
            $receiptAttachment->file_path,
            $receiptAttachment->file_name,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "{$disposition}; filename=\"" . addslashes($receiptAttachment->file_name) . "\"",
            ]
        );
    }

    /**
     * Calcula coordenadas óptimas para la firma visible AutoFirma cuando se firman PDF(s) adjunto(s).
     */
    protected function resolveSignatureCoordinates(Activity $activity, $attachment, ?string $signerEmail = null): ?array
    {
        $meta = $activity->metadata ?? [];
        if (($meta['signature_source'] ?? 'generated') !== 'attachments' || !$attachment) {
            return null;
        }

        // Si el Acuerdo proviene de Dietas, posicionar en la casilla izquierda (autorizante) o derecha (beneficiario)
        if (!empty($meta['source_allowance_ids'])) {
            $role = null;
            foreach ($meta['member_signatures'] ?? [] as $sig) {
                $matchesUser = auth()->check() && (int) ($sig['user_id'] ?? 0) === (int) auth()->id();
                $matchesEmail = $signerEmail && mb_strtolower((string) ($sig['email'] ?? '')) === mb_strtolower($signerEmail);
                if ($matchesUser || $matchesEmail) {
                    $role = $sig['allowance_role'] ?? null;
                    break;
                }
            }

            if ($role === 'authorizer') {
                return ['page' => 1, 'llx' => 36, 'lly' => 36, 'urx' => 270, 'ury' => 96];
            }
            if ($role === 'beneficiary') {
                return ['page' => 1, 'llx' => 325, 'lly' => 36, 'urx' => 559, 'ury' => 96];
            }
        }

        $existingSignaturesCount = 0;
        foreach ($meta['member_signatures'] ?? [] as $sig) {
            if (!empty($sig['signed_at'])) {
                $existingSignaturesCount++;
            }
        }
        foreach ($meta['guests'] ?? [] as $guest) {
            if (!empty($guest['signed_at'])) {
                $existingSignaturesCount++;
            }
        }

        $absolutePath = \Illuminate\Support\Facades\Storage::disk($attachment->disk)->path($attachment->file_path);

        return app(\App\Services\SignableAttachmentService::class)
            ->detectOptimalSignatureCoordinates($absolutePath, $existingSignaturesCount);
    }

    /**
     * Muestra la página de éxito.
     */
    public function success()
    {
        return view('agreements.signature.success');
    }
}
