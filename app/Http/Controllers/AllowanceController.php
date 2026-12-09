<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Http\Controllers;

use App\Factories\ActivityFactory;
use App\Jobs\ProcessAllowanceExportJob;
use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\Activities\AllowanceActivity;
use App\Models\AllowanceRoute;
use App\Models\ExportJob;
use App\Models\Team;
use App\Models\User;
use App\Models\UserAllowanceSetting;
use App\Services\Ai\GeminiService;
use App\Services\AllowancePdfComposer;
use App\Services\ExportGuardService;
use App\Services\RouteDistanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AllowanceController extends Controller
{
    /**
     * Comprueba autorización granular de 2 niveles:
     * 1) El administrador global habilitó Dietas para el equipo (settings.allowances_enabled)
     * 2) El coordinador habilitó Dietas para el usuario en el equipo (team_user.allow_allowances)
     */
    protected function ensureAllowancesEnabled(Team $team): void
    {
        $user = auth()->user();
        if (!$user || !$user->hasAllowancesEnabledForTeam($team->id)) {
            abort(403, 'El módulo de Dietas y Desplazamientos no está habilitado para tu cuenta en este equipo.');
        }
    }

    /**
     * Genera el PDF oficial "JUSTIFICACIÓN DE DIETAS" clonando el formato oficial.
     */
    public function pdf(Request $request, Team $team, Activity $activity, AllowancePdfComposer $pdfComposer, ExportGuardService $exportGuard)
    {
        $this->ensureAllowancesEnabled($team);
        if ($activity->team_id !== $team->id || $activity->type !== 'allowance') {
            abort(404);
        }
        if (auth()->user()->cannot('view', $activity)) {
            abort(403);
        }

        return $exportGuard->runWithSyncSlot(function () use ($request, $team, $activity, $pdfComposer) {
            [$pdfBytes, $filename] = $this->renderSingleAllowancePdfBytes(
                $team,
                $activity,
                $pdfComposer,
                $request->boolean('include_tickets', false),
                $request->boolean('include_accreditations', false),
                $request->boolean('include_attachments', false)
            );
            $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

            return response($pdfBytes, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            ]);
        });
    }

    /**
     * Genera un Acuerdo enlazado con el PDF de una dieta para firmarlo en Sede Electrónica (AutoFirma).
     */
    public function sendToSignature(Request $request, Team $team, Activity $activity, AllowancePdfComposer $pdfComposer, ExportGuardService $exportGuard)
    {
        $this->ensureAllowancesEnabled($team);
        if ($activity->team_id !== $team->id || $activity->type !== 'allowance') {
            abort(404);
        }
        if (auth()->user()->cannot('view', $activity)) {
            abort(403);
        }

        $agreement = $this->createSignatureAgreementForAllowances(
            $team,
            collect([$activity]),
            [
                'include_summary'        => false,
                'include_tickets'        => $request->boolean('include_tickets', true),
                'include_accreditations' => $request->boolean('include_accreditations', true),
                'include_attachments'    => $request->boolean('include_attachments', true),
                'force_batch'            => false,
            ],
            $pdfComposer,
            $exportGuard
        );

        return redirect()->route('teams.activities.show', [$team, $agreement])
            ->with('success', 'Acuerdo de firma generado con el PDF de la dieta adjunto. Ya puedes firmarlo con AutoFirma o añadir más firmantes.');
    }

    /**
     * Genera un Acuerdo enlazado con el dossier PDF de varias dietas seleccionadas para firmarlo en Sede Electrónica.
     */
    public function batchSendToSignature(Request $request, Team $team, AllowancePdfComposer $pdfComposer, ExportGuardService $exportGuard)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        $validated = $request->validate([
            'ids'                    => 'required|array|min:1',
            'ids.*'                  => 'integer',
            'include_summary'        => 'nullable|boolean',
            'include_tickets'        => 'nullable|boolean',
            'include_accreditations' => 'nullable|boolean',
            'include_attachments'    => 'nullable|boolean',
        ]);

        $user = auth()->user();
        $activities = $team->activities()
            ->where('type', 'allowance')
            ->whereIn('id', $validated['ids'])
            ->with(['creator', 'attachments'])
            ->get()
            ->filter(fn(Activity $a) => $user->can('view', $a))
            ->sortBy(fn(Activity $a) => data_get($a->metadata, 'travel_date') ?: $a->created_at?->format('Y-m-d'))
            ->values();

        if ($activities->isEmpty()) {
            return back()->with('error', 'No tienes acceso a ninguna de las dietas seleccionadas.');
        }

        $agreement = $this->createSignatureAgreementForAllowances(
            $team,
            $activities,
            [
                'include_summary'        => $request->boolean('include_summary', $activities->count() > 1),
                'include_tickets'        => $request->boolean('include_tickets', true),
                'include_accreditations' => $request->boolean('include_accreditations', true),
                'include_attachments'    => $request->boolean('include_attachments', true),
                'force_batch'            => $activities->count() > 1,
            ],
            $pdfComposer,
            $exportGuard
        );

        return redirect()->route('teams.activities.show', [$team, $agreement])
            ->with('success', 'Acuerdo de firma generado con el dossier PDF (' . $activities->count() . ' dieta(s)). Ya puedes firmarlo con AutoFirma o añadir más firmantes.');
    }

    /**
     * @return array{0: string, 1: string} [pdfBytes, fileName]
     */
    protected function renderSingleAllowancePdfBytes(
        Team $team,
        Activity $activity,
        AllowancePdfComposer $pdfComposer,
        bool $includeTickets,
        bool $includeAccreditations,
        bool $includeAttachments
    ): array {
        /** @var AllowanceActivity $allowance */
        $allowance = $activity->asSubtype();
        $data = $allowance->getAllowanceData();
        $owner = $activity->creator ?? auth()->user();
        $userSettings = UserAllowanceSetting::forUser($owner);

        $pdfBytes = Pdf::loadView('pdf.allowance-justification', [
            'activity'    => $allowance,
            'team'        => $team,
            'data'        => $data,
            'logoDataUri' => $userSettings->logo_data_uri,
            'owner'       => $owner,
        ])->setPaper('a4', 'portrait')->output();

        if ($includeTickets || $includeAccreditations || $includeAttachments) {
            $activity->loadMissing('attachments');
            $annexItems = AllowancePdfComposer::collectFromActivities(
                collect([$activity]),
                $includeTickets,
                $includeAccreditations,
                $includeAttachments,
                auth()->user()
            );
            if (!empty($annexItems)) {
                $pdfBytes = $pdfComposer->appendAttachments($pdfBytes, $annexItems);
            }
        }

        $filename = 'justificacion-dieta-' . Str::slug($activity->title) . '-' . ($data['travel_date'] ?: date('Y-m-d')) . '.pdf';
        return [$pdfBytes, $filename];
    }

    protected function createSignatureAgreementForAllowances(
        Team $team,
        \Illuminate\Support\Collection $activities,
        array $options,
        AllowancePdfComposer $pdfComposer,
        ExportGuardService $exportGuard
    ): Activity {
        $user = auth()->user();

        [$pdfBytes, $fileName] = $exportGuard->runWithSyncSlot(function () use ($team, $activities, $options, $pdfComposer, $user) {
            if ($activities->count() === 1 && empty($options['force_batch'])) {
                return $this->renderSingleAllowancePdfBytes(
                    $team,
                    $activities->first(),
                    $pdfComposer,
                    (bool) ($options['include_tickets'] ?? true),
                    (bool) ($options['include_accreditations'] ?? true),
                    (bool) ($options['include_attachments'] ?? true)
                );
            }

            $entries = [];
            $logoCache = [];
            foreach ($activities as $act) {
                /** @var AllowanceActivity $sub */
                $sub = $act->asSubtype();
                $data = $sub->getAllowanceData();
                $owner = $act->creator ?? $user;
                $ownerKey = $owner ? $owner->id : 0;
                if (!array_key_exists($ownerKey, $logoCache)) {
                    $logoCache[$ownerKey] = UserAllowanceSetting::forUser($owner)->logo_data_uri;
                }
                $entries[] = [
                    'uuid'        => $act->uuid,
                    'title'       => $act->title,
                    'data'        => $data,
                    'logoDataUri' => $logoCache[$ownerKey],
                    'ownerName'   => $owner?->name ?? '',
                ];
            }

            $userSettings = UserAllowanceSetting::forUser($user);
            $bytes = Pdf::loadView('pdf.allowance-batch', [
                'entries'            => $entries,
                'includeSummary'     => (bool) ($options['include_summary'] ?? true),
                'receiptAnnexes'     => [],
                'userSettings'       => $userSettings,
                'summaryLogoDataUri' => $userSettings->logo_data_uri,
                'teamName'           => $team->name,
                'generatedBy'        => $user,
            ])->setPaper('a4', 'portrait')->output();

            $includeTickets = (bool) ($options['include_tickets'] ?? true);
            $includeAccreditations = (bool) ($options['include_accreditations'] ?? true);
            $includeAttachments = (bool) ($options['include_attachments'] ?? true);

            if ($includeTickets || $includeAccreditations || $includeAttachments) {
                $annexItems = AllowancePdfComposer::collectFromActivities(
                    $activities,
                    $includeTickets,
                    $includeAccreditations,
                    $includeAttachments,
                    $user
                );
                if (!empty($annexItems)) {
                    $bytes = $pdfComposer->appendAttachments($bytes, $annexItems);
                }
            }

            $name = 'dossier-dietas-' . $activities->count() . '-registros-' . date('Ymd-His') . '.pdf';
            return [$bytes, $name];
        });

        $totalSum = 0.0;
        $lines = [];
        $signersMap = [$user->id => $user];

        foreach ($activities as $act) {
            /** @var AllowanceActivity $sub */
            $sub = $act->asSubtype();
            $d = $sub->getAllowanceData();
            $amt = (float) ($d['total_amount'] ?? 0);
            $totalSum += $amt;
            $lines[] = '- ' . $act->title . ' (' . ($d['travel_date'] ?? '-') . '): ' . number_format($amt, 2, ',', '.') . ' €';
            if ($act->creator) {
                $signersMap[$act->creator->id] = $act->creator;
            }
        }

        $authorizerId = null;
        // Intentar incluir al autorizante si coincide con algún miembro del equipo
        $authorizerName = trim((string) (UserAllowanceSetting::forUser($user)->authorizer_name ?? ''));
        if ($authorizerName !== '') {
            $needle = mb_strtolower($authorizerName);
            $matchedMember = $team->members->first(function (User $m) use ($needle) {
                $full = mb_strtolower(trim($m->name . ' ' . ($m->family_name1 ?? '') . ' ' . ($m->family_name2 ?? '')));
                return $full === $needle || mb_strtolower((string) $m->name) === $needle;
            });
            if ($matchedMember) {
                $signersMap[$matchedMember->id] = $matchedMember;
                $authorizerId = $matchedMember->id;
            }
        }

        $memberSignatures = [];
        foreach ($signersMap as $signer) {
            $memberSignatures[] = [
                'user_id'        => $signer->id,
                'name'           => $signer->name,
                'email'          => $signer->email,
                'allowance_role' => ($authorizerId !== null && (int) $signer->id === (int) $authorizerId) ? 'authorizer' : 'beneficiary',
                'token'          => (string) Str::uuid(),
                'sent_at'        => now()->toIso8601String(),
                'signed_at'      => null,
            ];
        }

        $title = $activities->count() === 1
            ? 'Firma Dieta: ' . $activities->first()->title
            : 'Firma Dossier Dietas (' . $activities->count() . ' registros · ' . number_format($totalSum, 2, ',', '.') . ' €)';

        $termsText = "Documento de liquidación de dietas y desplazamientos generado para firma electrónica:\n\n"
            . implode("\n", $lines)
            . "\n\n**Total a indemnizar:** " . number_format($totalSum, 2, ',', '.') . ' €';

        $agreement = Activity::create([
            'team_id'       => $team->id,
            'created_by_id' => $user->id,
            'type'          => 'agreement',
            'title'         => Str::limit($title, 250),
            'description'   => $termsText,
            'status'        => ['value' => 'pending'],
            'metadata'      => [
                'signature_source'     => 'attachments',
                'agreement_date'       => now()->format('Y-m-d'),
                'terms'                => $termsText,
                'member_signatures'    => $memberSignatures,
                'guests'               => [],
                'source_allowance_ids' => $activities->pluck('id')->map(fn($v) => (int) $v)->values()->all(),
            ],
        ]);

        $storagePath = 'activities/' . $agreement->id . '/' . Str::random(40) . '.pdf';
        Storage::disk('local')->put($storagePath, $pdfBytes);

        $attachment = ActivityAttachment::create([
            'activity_id' => $agreement->id,
            'uploaded_by' => $user->id,
            'category'    => 'attachment',
            'file_name'   => $fileName,
            'file_path'   => $storagePath,
            'mime_type'   => 'application/pdf',
            'file_size'   => strlen($pdfBytes),
            'disk'        => 'local',
        ]);

        $meta = $agreement->metadata ?? [];
        $meta['source_attachment_ids'] = [$attachment->id];
        $agreement->updateQuietly(['metadata' => $meta]);

        $syncData = [];
        foreach (array_keys($signersMap) as $uid) {
            $syncData[$uid] = ['assigned_at' => now()];
        }
        $agreement->assignedTo()->sync($syncData);

        return $agreement;
    }

    /**
     * Cambio rápido de estado de la dieta (pending | submitted | paid | cancelled).
     */
    public function updateStatus(Request $request, Team $team, Activity $activity)
    {
        $this->ensureAllowancesEnabled($team);
        if ($activity->team_id !== $team->id || $activity->type !== 'allowance') {
            abort(404);
        }
        if (auth()->user()->cannot('update', $activity)) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,submitted,paid,cancelled',
        ]);

        $newStatus = $validated['status'];
        $meta = $activity->metadata ?? [];

        if ($newStatus === 'submitted' && empty($meta['submitted_at'])) {
            $meta['submitted_at'] = now()->toIso8601String();
        } elseif ($newStatus === 'paid') {
            if (empty($meta['submitted_at'])) {
                $meta['submitted_at'] = now()->toIso8601String();
            }
            if (empty($meta['paid_at'])) {
                $meta['paid_at'] = now()->toIso8601String();
            }
        } elseif ($newStatus === 'pending') {
            $meta['submitted_at'] = null;
            $meta['paid_at'] = null;
        }

        $progress = match ($newStatus) {
            'paid', 'cancelled' => 100,
            'submitted'         => 50,
            default             => 0,
        };

        $oldStatus = $activity->status_value;
        $activity->update([
            'status'              => ['value' => $newStatus],
            'progress_percentage' => $progress,
            'metadata'            => $meta,
        ]);

        if (method_exists($activity, 'syncKanbanColumn')) {
            $activity->syncKanbanColumn();
        }

        $activity->histories()->create([
            'user_id'    => auth()->id(),
            'action'     => 'status_changed',
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $newStatus],
            'notes'      => 'Estado de dieta actualizado a: ' . (AllowanceActivity::STATUS_LABELS[$newStatus] ?? $newStatus),
        ]);

        if (class_exists(\App\Jobs\SyncAllowanceWithCth::class)) {
            \App\Jobs\SyncAllowanceWithCth::dispatch($activity->id);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'      => true,
                'status'       => $newStatus,
                'status_label' => AllowanceActivity::STATUS_LABELS[$newStatus] ?? $newStatus,
                'submitted_at' => $meta['submitted_at'] ?? null,
                'paid_at'      => $meta['paid_at'] ?? null,
            ]);
        }

        return back()->with('success', 'Estado de la dieta actualizado a "' . (AllowanceActivity::STATUS_LABELS[$newStatus] ?? $newStatus) . '".');
    }

    /**
     * Panel de informes y gestión de Dietas y Desplazamientos con filtro desde/hasta.
     */
    public function reports(Request $request, Team $team)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        [$items, $filters, $kpis] = $this->buildReportQuery($request, $team);
        $userSettings = UserAllowanceSetting::forUser(auth()->user());
        $isManager = $team->isManager(auth()->user());

        return view('teams.allowances.reports', [
            'team'         => $team,
            'items'        => $items,
            'filters'      => $filters,
            'kpis'         => $kpis,
            'members'      => $team->members,
            'isManager'    => $isManager,
            'userSettings' => $userSettings,
        ]);
    }

    /**
     * Exporta el informe resumido de dietas en PDF (encolado en `exports` con caché por huella y rate limit).
     */
    public function exportReportPdf(Request $request, Team $team, ExportGuardService $exportGuard)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        $user = auth()->user();
        $filters = [
            'from'    => $request->input('from', now()->startOfYear()->format('Y-m-d')),
            'to'      => $request->input('to', now()->endOfYear()->format('Y-m-d')),
            'status'  => (string) $request->input('status', ''),
            'user_id' => (string) $request->input('user_id', ''),
            'search'  => trim((string) $request->input('search', '')),
        ];

        $maxUpdated = $team->activities()->where('type', 'allowance')->max('updated_at');
        $fingerprint = $exportGuard->makeFingerprint([
            'v'           => 1,
            'type'        => 'allowance_report_pdf',
            'team_id'     => $team->id,
            'user_id'     => $user->id,
            'filters'     => $filters,
            'max_updated' => (string) $maxUpdated,
        ]);

        return $this->enqueueOrReturnCachedExport(
            $request,
            $exportGuard,
            $user,
            $team,
            'allowance_report_pdf',
            'Informe PDF (' . ($filters['from'] ?: 'inicio') . ' a ' . ($filters['to'] ?: 'hoy') . ')',
            $fingerprint,
            ['filters' => $filters],
            1,
            'pdf',
            false
        );
    }

    /**
     * Exporta el informe resumido de dietas en CSV compatible con Excel.
     */
    public function exportReportCsv(Request $request, Team $team)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        [$items, $filters, $kpis] = $this->buildReportQuery($request, $team);

        $filename = 'informe-dietas-' . ($filters['from'] ?: 'inicio') . '-a-' . ($filters['to'] ?: date('Y-m-d')) . '.csv';

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para Excel en español
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Fecha viaje',
                'Fecha fin',
                'Asunto / Evento',
                'Destino',
                'Beneficiario',
                'Entidad',
                'Estado',
                'Km',
                'Vehículo propio (€)',
                'Transporte público (€)',
                'Otros desplaz. (€)',
                'Total A (€)',
                'Media dieta (€)',
                'Dieta entera (€)',
                'Pernoctar (€)',
                'Total B (€)',
                'TOTAL A+B (€)',
                'Nº Tickets',
                'Nº Acreditativos',
                'Fecha presentación',
                'Fecha cobro',
            ], ';');

            foreach ($items as $item) {
                $d = $item['data'];
                fputcsv($out, [
                    !empty($d['travel_date']) ? Carbon::parse($d['travel_date'])->format('d/m/Y') : '',
                    !empty($d['travel_end_date']) ? Carbon::parse($d['travel_end_date'])->format('d/m/Y') : '',
                    $item['activity']->title,
                    $d['destination'] ?? '',
                    trim(($d['beneficiary_treatment'] ?? '') . ' ' . ($d['beneficiary_name'] ?? '')),
                    $d['entity_name'] ?? '',
                    AllowanceActivity::STATUS_LABELS[$item['status']] ?? $item['status'],
                    number_format((float) ($d['distance_km'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['own_vehicle_total'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['public_transport_amount'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['other_travel_amount'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['total_a'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['half_diet_total'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['full_diet_total'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['overnight_total'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['total_b'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['total_amount'] ?? 0), 2, ',', ''),
                    $item['receipts_count'],
                    $item['accreditations_count'] ?? 0,
                    !empty($d['submitted_at']) ? Carbon::parse($d['submitted_at'])->format('d/m/Y') : '',
                    !empty($d['paid_at']) ? Carbon::parse($d['paid_at'])->format('d/m/Y') : '',
                ], ';');
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Guarda la configuración personal del usuario para dietas (entidad, logo, autorizante, tarifas).
     */
    public function updateSettings(Request $request, Team $team)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        $validated = $request->validate([
            'entity_name'              => 'nullable|string|max:255',
            'municipality'             => 'nullable|string|max:255',
            'default_origin_address'   => 'nullable|string|max:255',
            'logo'                     => 'nullable|image|max:4096',
            'remove_logo'              => 'nullable|boolean',
            'beneficiary_treatment'    => 'nullable|string|max:32',
            'beneficiary_name_default' => 'nullable|string|max:255',
            'beneficiary_role_default' => 'nullable|string|max:255',
            'authorizer_treatment'     => 'nullable|string|max:32',
            'authorizer_name'          => 'nullable|string|max:255',
            'authorizer_role'          => 'nullable|string|max:255',
            'left_signature_label'     => 'nullable|string|max:255',
            'right_signature_label'    => 'nullable|string|max:255',
            'default_vehicle_plate'    => 'nullable|string|max:32',
            'km_rate'                  => 'required|numeric|min:0|max:99',
            'half_diet_rate'           => 'required|numeric|min:0|max:9999',
            'full_diet_rate'           => 'required|numeric|min:0|max:9999',
            'overnight_rate'           => 'required|numeric|min:0|max:9999',
        ]);

        $user = auth()->user();
        $setting = UserAllowanceSetting::firstOrNew(['user_id' => $user->id]);

        if ($request->boolean('remove_logo') && $setting->logo_path) {
            Storage::disk('public')->delete($setting->logo_path);
            $setting->logo_path = null;
        }

        if ($request->hasFile('logo')) {
            if ($setting->logo_path) {
                Storage::disk('public')->delete($setting->logo_path);
            }
            $setting->logo_path = $request->file('logo')->store("allowance_logos/user_{$user->id}", 'public');
        }

        $setting->fill(collect($validated)->except(['logo', 'remove_logo'])->toArray());
        $setting->user_id = $user->id;
        $setting->save();

        if (class_exists(\App\Jobs\SyncAllowanceSettingsWithCth::class)) {
            \App\Jobs\SyncAllowanceSettingsWithCth::dispatch($user->id);
        }

        return back()->with('success', 'Tu configuración personal de entidad, escudo y tarifas de dietas se ha guardado correctamente.');
    }

    /**
     * Analiza un ticket/justificante con Ax.ia (Gemini) y devuelve los datos detectados
     * y sugerencias para completar lo que falte en el ticket y en la dieta.
     */
    public function analyzeReceiptWithAi(Request $request, Team $team, Activity $activity, ActivityAttachment $attachment)
    {
        if (!auth()->user()?->hasAllowancesEnabledForTeam($team->id)) {
            return response()->json(['success' => false, 'message' => 'Módulo de Dietas no habilitado para tu cuenta en este equipo.'], 403);
        }
        if ($activity->team_id !== $team->id || $activity->type !== 'allowance' || $attachment->activity_id !== $activity->id) {
            return response()->json(['success' => false, 'message' => 'Justificante no encontrado.'], 404);
        }
        if (auth()->user()->cannot('update', $activity)) {
            return response()->json(['success' => false, 'message' => 'No tienes permisos para editar esta dieta.'], 403);
        }
        if ($attachment->disk === 'google_drive' || !Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            return response()->json(['success' => false, 'message' => 'El archivo del justificante debe estar almacenado localmente para analizarlo con IA.'], 422);
        }

        try {
            $absolutePath = Storage::disk($attachment->disk)->path($attachment->file_path);
            $mime = $attachment->mime_type ?: (Storage::disk($attachment->disk)->mimeType($attachment->file_path) ?: 'application/octet-stream');

            /** @var AllowanceActivity $sub */
            $sub = $activity->asSubtype();
            $currentData = array_merge($sub->getAllowanceData(), ['title' => $activity->title]);

            $gemini = app(GeminiService::class)->forUser(auth()->user(), $team->id);
            $extracted = $gemini->analyzeAllowanceReceipt($absolutePath, $mime, $currentData);

            $missingInAllowance = [
                'destination'     => empty($currentData['destination']) && !empty($extracted['destination']),
                'travel_date'     => empty($currentData['travel_date']) && !empty($extracted['receipt_date']),
                'travel_schedule' => empty($currentData['travel_schedule']) && !empty($extracted['travel_schedule']),
            ];

            return response()->json([
                'success'     => true,
                'extracted'   => $extracted,
                'ticket'      => [
                    'id'           => $attachment->id,
                    'receipt_type' => $attachment->receipt_type,
                    'label'        => $attachment->label,
                    'amount'       => $attachment->amount !== null ? (float) $attachment->amount : null,
                ],
                'allowance'   => [
                    'destination'             => $currentData['destination'] ?? '',
                    'travel_date'             => $currentData['travel_date'] ?? '',
                    'travel_schedule'         => $currentData['travel_schedule'] ?? '',
                    'public_transport_amount' => (float) ($currentData['public_transport_amount'] ?? 0),
                    'other_travel_amount'     => (float) ($currentData['other_travel_amount'] ?? 0),
                ],
                'missing'     => $missingInAllowance,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Error al analizar el justificante con IA.',
            ], 422);
        }
    }

    /**
     * Aplica los datos confirmados por el usuario (extraídos por IA) al ticket y a los campos faltantes de la dieta.
     */
    public function applyReceiptAiData(Request $request, Team $team, Activity $activity, ActivityAttachment $attachment)
    {
        if (!auth()->user()?->hasAllowancesEnabledForTeam($team->id)) {
            return response()->json(['success' => false, 'message' => 'Módulo de Dietas no habilitado para tu cuenta en este equipo.'], 403);
        }
        if ($activity->team_id !== $team->id || $activity->type !== 'allowance' || $attachment->activity_id !== $activity->id) {
            return response()->json(['success' => false, 'message' => 'Justificante no encontrado.'], 404);
        }
        if (auth()->user()->cannot('update', $activity)) {
            return response()->json(['success' => false, 'message' => 'No tienes permisos para editar esta dieta.'], 403);
        }

        $validated = $request->validate([
            'receipt_type'         => 'nullable|string|in:' . implode(',', array_keys(AllowanceActivity::RECEIPT_TYPES)),
            'label'                => 'nullable|string|max:255',
            'amount'               => 'nullable|numeric|min:0|max:999999.99',
            'apply_destination'    => 'nullable|boolean',
            'destination'          => 'nullable|string|max:255',
            'apply_travel_date'    => 'nullable|boolean',
            'travel_date'          => 'nullable|date',
            'apply_schedule'       => 'nullable|boolean',
            'travel_schedule'      => 'nullable|string|max:255',
            'apply_amount_to'      => 'nullable|in:none,public_transport_amount,other_travel_amount',
        ]);

        // 1. Actualizar datos del ticket
        $attachment->update([
            'category'     => 'receipt',
            'receipt_type' => $validated['receipt_type'] ?? $attachment->receipt_type,
            'label'        => array_key_exists('label', $validated) && $validated['label'] !== '' ? $validated['label'] : $attachment->label,
            'amount'       => array_key_exists('amount', $validated) && $validated['amount'] !== null && $validated['amount'] !== '' ? (float) $validated['amount'] : $attachment->amount,
        ]);

        // 2. Actualizar campos faltantes / solicitados de la dieta y recalcular totales
        $meta = $activity->metadata ?? [];
        $allowanceChanged = false;

        if ($request->boolean('apply_destination') && !empty($validated['destination'])) {
            $meta['destination'] = $validated['destination'];
            $allowanceChanged = true;
        }
        if ($request->boolean('apply_travel_date') && !empty($validated['travel_date'])) {
            $meta['travel_date'] = $validated['travel_date'];
            $allowanceChanged = true;
        }
        if ($request->boolean('apply_schedule') && !empty($validated['travel_schedule'])) {
            $meta['travel_schedule'] = $validated['travel_schedule'];
            $allowanceChanged = true;
        }

        $applyTarget = $validated['apply_amount_to'] ?? 'none';
        $ticketAmount = isset($validated['amount']) && $validated['amount'] !== '' ? (float) $validated['amount'] : 0.0;
        if ($applyTarget !== 'none' && $ticketAmount > 0) {
            $currentVal = (float) ($meta[$applyTarget] ?? 0);
            $meta[$applyTarget] = round($currentVal + $ticketAmount, 2);
            $allowanceChanged = true;
        }

        if ($allowanceChanged) {
            $defaults = UserAllowanceSetting::forUser($activity->creator ?? auth()->user());
            $meta = AllowanceActivity::normalizeMetadataTotals($meta, $defaults);
            $updatePayload = ['metadata' => $meta];
            if ($request->boolean('apply_travel_date') && !empty($validated['travel_date'])) {
                $updatePayload['scheduled_date'] = Carbon::parse($validated['travel_date']);
            }
            $activity->update($updatePayload);
        }

        if (class_exists(\App\Jobs\SyncAllowanceWithCth::class)) {
            \App\Jobs\SyncAllowanceWithCth::dispatch($activity->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Datos extraídos por IA aplicados correctamente.',
        ]);
    }

    /**
     * Calcula la distancia por carretera entre el origen habitual del usuario (o personalizado) y el destino.
     */
    public function calculateDistance(Request $request, Team $team, RouteDistanceService $distanceService)
    {
        if (auth()->user()->cannot('view', $team) || !auth()->user()->hasAllowancesEnabledForTeam($team->id)) {
            return response()->json(['success' => false, 'message' => 'Módulo de Dietas no habilitado para tu cuenta en este equipo.'], 403);
        }

        $validated = $request->validate([
            'origin'        => 'nullable|string|max:255',
            'destination'   => 'required|string|max:255',
            'round_trip'    => 'nullable|boolean',
            'trips'         => 'nullable|integer|min:1|max:60',
            'force_refresh' => 'nullable|boolean',
        ]);

        $user = auth()->user();
        $settings = UserAllowanceSetting::forUser($user);
        $origin = trim((string) ($validated['origin'] ?? ''));
        if ($origin === '') {
            $origin = trim((string) ($settings->default_origin_address ?: $settings->municipality ?: $settings->entity_name ?: ''));
        }

        if ($origin === '') {
            return response()->json([
                'success' => false,
                'message' => 'Indica una dirección de origen o configúrala en «Mi Entidad, Escudo y Tarifas».',
            ], 422);
        }

        try {
            $roundTrip = $request->has('round_trip') ? $request->boolean('round_trip') : true;
            $trips = (int) ($validated['trips'] ?? 1);
            $forceRefresh = $request->boolean('force_refresh', false);

            // 1. Reutilizar ruta ya guardada en la base de datos local (0 llamadas externas)
            if (!$forceRefresh) {
                $saved = AllowanceRoute::findForUser($user->id, $origin, $validated['destination']);
                if ($saved) {
                    $saved->increment('times_used');
                    $saved->update(['last_used_at' => now()]);
                    return response()->json([
                        'success' => true,
                        'route'   => $saved->toRoutePayload($roundTrip, $trips),
                    ]);
                }
            }

            // 2. Calcular ruta por carretera (Google Maps / OSRM + fallback Ax.ia) y guardarla en BD local
            $route = $distanceService->calculate(
                $origin,
                $validated['destination'],
                $roundTrip,
                $trips,
                $user,
                $team->id
            );

            $saved = AllowanceRoute::remember($user->id, $origin, $validated['destination'], $route);
            $route['from_database'] = false;
            $route['saved_to_database'] = true;
            $route['times_used'] = (int) $saved->times_used;

            return response()->json([
                'success' => true,
                'route'   => $route,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'No se pudo calcular la ruta.',
            ], 422);
        }
    }

    /**
     * Encola (o devuelve desde caché) un Dossier PDF con las dietas seleccionadas (portada + hojas oficiales + anexos).
     */
    public function batchPdf(Request $request, Team $team, ExportGuardService $exportGuard)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        $validated = $request->validate([
            'ids'                    => 'required|array|min:1',
            'ids.*'                  => 'integer',
            'include_summary'        => 'nullable|boolean',
            'include_tickets'        => 'nullable|boolean',
            'include_accreditations' => 'nullable|boolean',
            'include_attachments'    => 'nullable|boolean',
            'inline'                 => 'nullable|boolean',
        ]);

        $user = auth()->user();
        $isManager = $team->isManager($user);

        $activities = $team->activities()
            ->where('type', 'allowance')
            ->whereIn('id', $validated['ids'])
            ->visibleTo($user, $isManager)
            ->get()
            ->filter(fn (Activity $a) => $user->can('view', $a))
            ->values();

        if ($activities->isEmpty()) {
            $msg = 'No se seleccionaron dietas válidas para imprimir.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $validIds = $activities->pluck('id')->map(fn ($i) => (int) $i)->sort()->values()->all();
        $includeSummary = $request->has('include_summary')
            ? $request->boolean('include_summary')
            : (count($validIds) > 1);
        $includeTickets = $request->boolean('include_tickets', false);
        $includeAccreditations = $request->boolean('include_accreditations', false);
        $includeAttachments = $request->boolean('include_attachments', false);
        $inline = $request->boolean('inline', false);

        $maxUpdated = $activities->max('updated_at');
        $attStats = ActivityAttachment::whereIn('activity_id', $validIds)
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(id), 0) as s, MAX(updated_at) as u')
            ->first();
        $fingerprint = $exportGuard->makeFingerprint([
            'v'                      => 2,
            'type'                   => 'allowance_batch_pdf',
            'team_id'                => $team->id,
            'ids'                    => $validIds,
            'include_summary'        => $includeSummary,
            'include_tickets'        => $includeTickets,
            'include_accreditations' => $includeAccreditations,
            'include_attachments'    => $includeAttachments,
            'max_updated'            => (string) $maxUpdated,
            'att_count'              => (int) ($attStats->c ?? 0),
            'att_sum'                => (int) ($attStats->s ?? 0),
            'att_updated'            => (string) ($attStats->u ?? ''),
        ]);

        $label = ($inline ? 'Vista previa PDF' : 'Dossier PDF') . ' (' . count($validIds) . ' dieta' . (count($validIds) > 1 ? 's' : '') . ')';

        return $this->enqueueOrReturnCachedExport(
            $request,
            $exportGuard,
            $user,
            $team,
            'allowance_batch_pdf',
            $label,
            $fingerprint,
            [
                'ids'                    => $validIds,
                'include_summary'        => $includeSummary,
                'include_tickets'        => $includeTickets,
                'include_accreditations' => $includeAccreditations,
                'include_attachments'    => $includeAttachments,
            ],
            count($validIds),
            'pdf',
            $inline
        );
    }

    /**
     * Exporta las dietas seleccionadas a CSV/Excel.
     */
    public function batchCsv(Request $request, Team $team)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        $validated = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $user = auth()->user();
        $isManager = $team->isManager($user);

        $activities = $team->activities()
            ->where('type', 'allowance')
            ->whereIn('id', $validated['ids'])
            ->with(['creator', 'attachments'])
            ->visibleTo($user, $isManager)
            ->get()
            ->filter(fn(Activity $a) => $user->can('view', $a))
            ->sortBy(fn(Activity $a) => data_get($a->metadata, 'travel_date') ?: $a->created_at?->format('Y-m-d'))
            ->values();

        $filename = 'dietas-seleccionadas-' . count($activities) . '-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($activities) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Fecha viaje', 'Fecha fin', 'Asunto / Evento', 'Destino', 'Beneficiario', 'Entidad', 'Estado',
                'Km', 'Vehículo propio (€)', 'Transporte público (€)', 'Otros desplaz. (€)', 'Total A (€)',
                'Media dieta (€)', 'Dieta entera (€)', 'Pernoctar (€)', 'Total B (€)', 'TOTAL A+B (€)',
                'Nº Tickets', 'Nº Acreditativos', 'Fecha presentación', 'Fecha cobro',
            ], ';');

            foreach ($activities as $act) {
                $d = $act->asSubtype()->getAllowanceData();
                $st = AllowanceActivity::normalizeStatus($act->status_value);
                fputcsv($out, [
                    !empty($d['travel_date']) ? Carbon::parse($d['travel_date'])->format('d/m/Y') : '',
                    !empty($d['travel_end_date']) ? Carbon::parse($d['travel_end_date'])->format('d/m/Y') : '',
                    $act->title,
                    $d['destination'] ?? '',
                    trim(($d['beneficiary_treatment'] ?? '') . ' ' . ($d['beneficiary_name'] ?? '')),
                    $d['entity_name'] ?? '',
                    AllowanceActivity::STATUS_LABELS[$st] ?? $st,
                    number_format((float) ($d['distance_km'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['own_vehicle_total'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['public_transport_amount'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['other_travel_amount'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['total_a'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['half_diet_total'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['full_diet_total'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['overnight_total'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['total_b'] ?? 0), 2, ',', ''),
                    number_format((float) ($d['total_amount'] ?? 0), 2, ',', ''),
                    $act->attachments->where('category', 'receipt')->count(),
                    $act->attachments->where('category', 'accreditation')->count(),
                    !empty($d['submitted_at']) ? Carbon::parse($d['submitted_at'])->format('d/m/Y') : '',
                    !empty($d['paid_at']) ? Carbon::parse($d['paid_at'])->format('d/m/Y') : '',
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Encola (o devuelve desde caché) la exportación JSON v2 en lote (streaming a disco en cola `exports`).
     */
    public function batchJson(Request $request, Team $team, ExportGuardService $exportGuard)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        $validated = $request->validate([
            'ids'                    => 'required|array|min:1',
            'ids.*'                  => 'integer',
            'include_tickets'        => 'nullable|boolean',
            'include_accreditations' => 'nullable|boolean',
        ]);

        $user = auth()->user();
        $isManager = $team->isManager($user);

        $activities = $team->activities()
            ->where('type', 'allowance')
            ->whereIn('id', $validated['ids'])
            ->visibleTo($user, $isManager)
            ->get()
            ->filter(fn (Activity $a) => $user->can('view', $a))
            ->values();

        if ($activities->isEmpty()) {
            $msg = 'No se seleccionaron dietas válidas para exportar.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $validIds = $activities->pluck('id')->map(fn ($i) => (int) $i)->sort()->values()->all();
        $includeTickets = $request->has('include_tickets') ? $request->boolean('include_tickets') : true;
        $includeAccreditations = $request->has('include_accreditations') ? $request->boolean('include_accreditations') : true;

        $maxUpdated = $activities->max('updated_at');
        $attCount = ActivityAttachment::whereIn('activity_id', $validIds)->count();
        $fingerprint = $exportGuard->makeFingerprint([
            'v'                      => 1,
            'type'                   => 'allowance_batch_json',
            'team_id'                => $team->id,
            'ids'                    => $validIds,
            'include_tickets'        => $includeTickets,
            'include_accreditations' => $includeAccreditations,
            'max_updated'            => (string) $maxUpdated,
            'att_count'              => $attCount,
        ]);

        $label = 'Exportación JSON (' . count($validIds) . ' dieta' . (count($validIds) > 1 ? 's' : '') . ')';

        return $this->enqueueOrReturnCachedExport(
            $request,
            $exportGuard,
            $user,
            $team,
            'allowance_batch_json',
            $label,
            $fingerprint,
            [
                'ids'                    => $validIds,
                'include_tickets'        => $includeTickets,
                'include_accreditations' => $includeAccreditations,
            ],
            count($validIds),
            'json',
            false
        );
    }

    /**
     * Centraliza caché por huella, rate limit, encolado en `exports` y respuesta síncrona/asíncrona.
     */
    protected function enqueueOrReturnCachedExport(
        Request $request,
        ExportGuardService $exportGuard,
        User $user,
        Team $team,
        string $type,
        string $label,
        string $fingerprint,
        array $payload,
        int $itemCount,
        string $format,
        bool $inline
    ) {
        if ($cached = $exportGuard->findCachedReady($user->id, $team->id, $type, $fingerprint)) {
            if ((bool) $cached->inline !== $inline) {
                $cached->inline = $inline;
                $cached->saveQuietly();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'ok'     => true,
                    'cached' => true,
                    'job'    => $cached->toFrontendArray(true),
                ]);
            }

            return redirect()->route('exports.download', ['uuid' => $cached->uuid, 'inline' => $inline ? 1 : 0]);
        }

        if ($guardError = $exportGuard->checkCanEnqueue($user->id, $itemCount, $format)) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $guardError], 429)
                : back()->with('error', $guardError);
        }

        $exportJob = ExportJob::create([
            'user_id'     => $user->id,
            'team_id'     => $team->id,
            'type'        => $type,
            'label'       => $label,
            'fingerprint' => $fingerprint,
            'payload'     => $payload,
            'status'      => ExportJob::STATUS_QUEUED,
            'inline'      => $inline,
            'expires_at'  => now()->addHours(24),
        ]);

        ProcessAllowanceExportJob::dispatch($exportJob->id)->onQueue('exports');
        $exportJob->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'ok'     => true,
                'cached' => false,
                'job'    => $exportJob->toFrontendArray(false),
            ]);
        }

        if ($exportJob->status === ExportJob::STATUS_READY) {
            return redirect()->route('exports.download', ['uuid' => $exportJob->uuid, 'inline' => $inline ? 1 : 0]);
        }

        if ($exportJob->status === ExportJob::STATUS_FAILED) {
            return back()->with('error', $exportJob->error_message ?: 'No se pudo generar la exportación.');
        }

        return back()->with('success', "⏳ {$label} encolada. Se descargará automáticamente en cuanto esté lista.");
    }

    /**
     * Actualiza el estado de múltiples dietas seleccionadas en bloque (y sincroniza con CTH).
     */
    public function batchStatus(Request $request, Team $team)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        $validated = $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer',
            'status' => 'required|in:pending,submitted,paid,cancelled',
        ]);

        $user = auth()->user();
        $newStatus = $validated['status'];
        $progress = match ($newStatus) {
            'paid', 'cancelled' => 100,
            'submitted'         => 50,
            default             => 0,
        };

        $activities = $team->activities()
            ->where('type', 'allowance')
            ->whereIn('id', $validated['ids'])
            ->get()
            ->filter(fn(Activity $a) => $user->can('update', $a));

        $updated = 0;
        foreach ($activities as $activity) {
            $meta = $activity->metadata ?? [];
            if ($newStatus === 'submitted' && empty($meta['submitted_at'])) {
                $meta['submitted_at'] = now()->toIso8601String();
            } elseif ($newStatus === 'paid') {
                if (empty($meta['submitted_at'])) $meta['submitted_at'] = now()->toIso8601String();
                if (empty($meta['paid_at'])) $meta['paid_at'] = now()->toIso8601String();
            } elseif ($newStatus === 'pending') {
                $meta['submitted_at'] = null;
                $meta['paid_at'] = null;
            }

            $activity->update([
                'status'              => ['value' => $newStatus],
                'progress_percentage' => $progress,
                'metadata'            => $meta,
            ]);

            if (method_exists($activity, 'syncKanbanColumn')) {
                $activity->syncKanbanColumn();
            }

            if (class_exists(\App\Jobs\SyncAllowanceWithCth::class)) {
                \App\Jobs\SyncAllowanceWithCth::dispatch($activity->id);
            }
            $updated++;
        }

        $label = AllowanceActivity::STATUS_LABELS[$newStatus] ?? $newStatus;
        return back()->with('success', "Se actualizaron {$updated} dieta(s) al estado \"{$label}\".");
    }

    /**
     * Recalcula en bloque las tarifas, importes y datos de entidad/autorizante de las dietas seleccionadas
     * usando la configuración vigente de "Mi Entidad, Escudo y Tarifas".
     */
    public function batchRecalculate(Request $request, Team $team)
    {
        $this->ensureAllowancesEnabled($team);
        if (auth()->user()->cannot('view', $team)) {
            abort(403);
        }

        $validated = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $user = auth()->user();
        $activities = $team->activities()
            ->where('type', 'allowance')
            ->whereIn('id', $validated['ids'])
            ->with('creator')
            ->get()
            ->filter(fn(Activity $a) => $user->can('update', $a));

        $updated = 0;
        foreach ($activities as $activity) {
            $owner = $activity->creator ?? $user;
            $settings = UserAllowanceSetting::where('user_id', $owner->id)->first()
                ?? UserAllowanceSetting::forUser($user);

            $meta = $activity->metadata ?? [];
            $meta['km_rate']        = (float) $settings->km_rate;
            $meta['half_diet_rate'] = (float) $settings->half_diet_rate;
            $meta['full_diet_rate'] = (float) $settings->full_diet_rate;
            $meta['overnight_rate'] = (float) $settings->overnight_rate;

            $meta['entity_name']           = $settings->entity_name ?? ($meta['entity_name'] ?? '');
            $meta['municipality']          = $settings->municipality ?? ($meta['municipality'] ?? '');
            $meta['beneficiary_treatment'] = $settings->beneficiary_treatment ?: ($meta['beneficiary_treatment'] ?? 'D.');
            if (!empty($settings->beneficiary_name_default)) {
                $meta['beneficiary_name'] = $settings->beneficiary_name_default;
            }
            if (!empty($settings->beneficiary_role_default)) {
                $meta['beneficiary_role'] = $settings->beneficiary_role_default;
            }
            $meta['authorizer_treatment']  = $settings->authorizer_treatment ?: ($meta['authorizer_treatment'] ?? 'D./Dña.');
            $meta['authorizer_name']       = $settings->authorizer_name ?? ($meta['authorizer_name'] ?? '');
            $meta['authorizer_role']       = $settings->authorizer_role ?? ($meta['authorizer_role'] ?? '');
            $meta['left_signature_label']  = $settings->left_signature_label ?: ($meta['left_signature_label'] ?? 'EL/LA RESPONSABLE');
            $meta['right_signature_label'] = $settings->right_signature_label ?: ($meta['right_signature_label'] ?? 'El CONCEJAL O FUNCIONARIO.');

            $meta = AllowanceActivity::normalizeMetadataTotals($meta, $settings);

            $activity->update([
                'metadata' => $meta,
            ]);

            if (class_exists(\App\Jobs\SyncAllowanceWithCth::class)) {
                \App\Jobs\SyncAllowanceWithCth::dispatch($activity->id);
            }
            $updated++;
        }

        return back()->with('success', "Se recalcularon {$updated} dieta(s) con las tarifas y datos de entidad actuales.");
    }

    /**
     * Sincronización manual inmediata (síncrona) de dietas existentes y configuración personal con sientiaCTH.
     * Si recibe ids[], sincroniza solo las seleccionadas; si no, sincroniza todas las dietas del usuario en el equipo.
     */
    public function syncWithCth(Request $request, Team $team)
    {
        $this->ensureAllowancesEnabled($team);
        $user = auth()->user();

        if (!$user->sync_with_cth) {
            return back()->with('error', 'Debes activar primero la sincronización con sientiaCTH en tu perfil de usuario.');
        }

        $apiUrl = rtrim((string) ($user->cth_api_url ?: config('services.cth.url')), '/');
        $secret = $user->cth_api_token ?: config('services.cth.secret');
        if (!$apiUrl || !$secret) {
            return back()->with('error', 'Falta configurar la URL o el token/secreto de CTH en tu perfil o en los ajustes del sistema.');
        }

        @set_time_limit(180);

        $ids = collect($request->input('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $isManager = $team->isManager($user);
        $query = $team->activities()
            ->where('type', 'allowance')
            ->with(['creator'])
            ->visibleTo($user, $isManager);

        if (!empty($ids)) {
            $query->whereIn('id', $ids);
            if (!$isManager) {
                $query->where('created_by_id', $user->id);
            }
        } else {
            // Sincronización global desde cabecera: sincroniza las dietas del propio usuario en este equipo
            $query->where('created_by_id', $user->id);
        }

        $activities = $query->orderBy('id')->get();

        // Sincronizar también la configuración personal de entidad, escudo y tarifas
        $settingsSynced = false;
        if (class_exists(\App\Jobs\SyncAllowanceSettingsWithCth::class)) {
            $settingsRes = (new \App\Jobs\SyncAllowanceSettingsWithCth($user->id))->execute();
            $settingsSynced = !empty($settingsRes['ok']);
        }

        if ($activities->isEmpty()) {
            if ($settingsSynced) {
                return back()->with('success', 'Configuración de entidad y tarifas sincronizada con CTH. No había dietas pendientes de sincronizar en este equipo.');
            }
            return back()->with('success', 'No se encontraron dietas para sincronizar con CTH en este equipo.');
        }

        $synced = 0;
        $skipped = 0;
        $failed = 0;
        $firstError = null;

        foreach ($activities as $activity) {
            $res = (new \App\Jobs\SyncAllowanceWithCth($activity->id))->execute();
            if (!empty($res['ok'])) {
                $synced++;
            } elseif (!empty($res['skipped'])) {
                $skipped++;
                $firstError = $firstError ?: ($res['error'] ?? null);
            } else {
                $failed++;
                $firstError = $firstError ?: ($res['error'] ?? null);
            }
        }

        if ($failed === 0 && $synced > 0) {
            $extra = $settingsSynced ? ' junto con tu configuración de entidad y tarifas' : '';
            $skipTxt = $skipped > 0 ? " ({$skipped} omitida(s) por no tener sincronización activa)" : '';
            return back()->with('success', "✅ Sincronizadas {$synced} dieta(s) con CTH{$extra}.{$skipTxt}");
        }

        if ($synced > 0) {
            return back()->with('error', "Sincronización parcial con CTH: {$synced} enviada(s), {$failed} con error" . ($firstError ? " ({$firstError})" : '') . '.');
        }

        return back()->with('error', "No se pudo sincronizar ninguna dieta con CTH" . ($firstError ? ": {$firstError}" : '.'));
    }

    /**
     * Construye los datos filtrados y KPIs para los informes de dietas.
     */
    protected function buildReportQuery(Request $request, Team $team): array
    {
        $user = auth()->user();
        $isManager = $team->isManager($user);

        $filters = [
            'from'    => $request->input('from', now()->startOfYear()->format('Y-m-d')),
            'to'      => $request->input('to', now()->endOfYear()->format('Y-m-d')),
            'status'  => $request->input('status', ''),
            'user_id' => $request->input('user_id', ''),
            'search'  => trim((string) $request->input('search', '')),
        ];

        $query = $team->activities()
            ->where('type', 'allowance')
            ->with(['creator', 'attachments'])
            ->visibleTo($user, $isManager);

        if (!$isManager) {
            $query->where(function ($q) use ($user) {
                $q->where('created_by_id', $user->id)
                  ->orWhereHas('assignedTo', fn($sq) => $sq->where('users.id', $user->id));
            });
        } elseif (!empty($filters['user_id'])) {
            $uid = (int) $filters['user_id'];
            $query->where(function ($q) use ($uid) {
                $q->where('created_by_id', $uid)
                  ->orWhereHas('assignedTo', fn($sq) => $sq->where('users.id', $uid));
            });
        }

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhere('metadata->destination', 'like', "%{$s}%")
                  ->orWhere('metadata->entity_name', 'like', "%{$s}%");
            });
        }

        $activities = $query->orderByDesc('created_at')->get();

        $fromDate = !empty($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : null;
        $toDate   = !empty($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : null;

        $items = $activities->map(function (Activity $activity) {
            /** @var AllowanceActivity $sub */
            $sub = $activity->asSubtype();
            $data = $sub->getAllowanceData();
            $travelDate = !empty($data['travel_date'])
                ? Carbon::parse($data['travel_date'])
                : $activity->created_at;

            $receipts = $activity->attachments->where('category', 'receipt');
            $accreditations = $activity->attachments->where('category', 'accreditation');
            $generalAttachments = $activity->attachments->filter(fn($a) => !in_array($a->category ?? 'attachment', ['receipt', 'accreditation'], true));

            return [
                'activity'             => $activity,
                'data'                 => $data,
                'status'               => AllowanceActivity::normalizeStatus($activity->status_value),
                'travel_date_obj'      => $travelDate,
                'receipts_count'       => $receipts->count(),
                'receipts_sum'         => round((float) $receipts->sum('amount'), 2),
                'accreditations_count' => $accreditations->count(),
                'attachments_count'    => $generalAttachments->count(),
            ];
        })->filter(function (array $item) use ($fromDate, $toDate, $filters) {
            if (!empty($filters['status']) && $item['status'] !== $filters['status']) return false;
            $d = $item['travel_date_obj'];
            if ($fromDate && $d->lt($fromDate)) return false;
            if ($toDate && $d->gt($toDate)) return false;
            return true;
        })->sortByDesc(fn($item) => $item['travel_date_obj']->timestamp)->values();

        $kpis = [
            'count'            => $items->count(),
            'total_amount'     => round($items->sum(fn($i) => (float) ($i['data']['total_amount'] ?? 0)), 2),
            'total_a'          => round($items->sum(fn($i) => (float) ($i['data']['total_a'] ?? 0)), 2),
            'total_b'          => round($items->sum(fn($i) => (float) ($i['data']['total_b'] ?? 0)), 2),
            'total_km'         => round($items->sum(fn($i) => (float) ($i['data']['distance_km'] ?? 0)), 2),
            'pending_count'    => $items->where('status', 'pending')->count(),
            'pending_amount'   => round($items->where('status', 'pending')->sum(fn($i) => (float) ($i['data']['total_amount'] ?? 0)), 2),
            'submitted_count'  => $items->where('status', 'submitted')->count(),
            'submitted_amount' => round($items->where('status', 'submitted')->sum(fn($i) => (float) ($i['data']['total_amount'] ?? 0)), 2),
            'paid_count'       => $items->where('status', 'paid')->count(),
            'paid_amount'      => round($items->where('status', 'paid')->sum(fn($i) => (float) ($i['data']['total_amount'] ?? 0)), 2),
        ];

        return [$items, $filters, $kpis];
    }
}
