<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Jobs;

use App\Factories\ActivityFactory;
use App\Models\Activity;
use App\Models\Activities\AllowanceActivity;
use App\Models\ExportJob;
use App\Models\Team;
use App\Models\User;
use App\Models\UserAllowanceSetting;
use App\Services\AllowancePdfComposer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Procesa exportaciones pesadas de Dietas y Desplazamientos en la cola dedicada `exports`
 * para no bloquear workers web (PHP-FPM) ni saturar CPU/RAM.
 */
class ProcessAllowanceExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 180;

    public function __construct(public int $exportJobId)
    {
        $this->onQueue('exports');
    }

    public function handle(AllowancePdfComposer $pdfComposer, ActivityFactory $activityFactory): void
    {
        $exportJob = ExportJob::find($this->exportJobId);
        if (!$exportJob) {
            return;
        }

        $exportJob->update([
            'status'        => ExportJob::STATUS_PROCESSING,
            'started_at'    => now(),
            'error_message' => null,
        ]);

        try {
            @set_time_limit(180);

            $user = User::findOrFail($exportJob->user_id);
            $team = Team::findOrFail($exportJob->team_id);
            $payload = $exportJob->payload ?? [];

            $diskName = $exportJob->disk ?: 'local';
            $disk = Storage::disk($diskName);
            $disk->makeDirectory('exports');

            if ($exportJob->type === 'allowance_batch_pdf') {
                [$relativePath, $fileName, $mime] = $this->buildBatchPdf($exportJob, $user, $team, $payload, $pdfComposer, $disk);
            } elseif ($exportJob->type === 'allowance_report_pdf') {
                [$relativePath, $fileName, $mime] = $this->buildReportPdf($exportJob, $user, $team, $payload, $disk);
            } elseif ($exportJob->type === 'allowance_batch_json') {
                [$relativePath, $fileName, $mime] = $this->buildBatchJsonStreaming($exportJob, $user, $team, $payload, $activityFactory, $disk);
            } else {
                throw new \RuntimeException('Tipo de exportación no soportado: ' . $exportJob->type);
            }

            $size = $disk->exists($relativePath) ? (int) $disk->size($relativePath) : 0;

            $exportJob->update([
                'status'       => ExportJob::STATUS_READY,
                'file_path'    => $relativePath,
                'file_name'    => $fileName,
                'mime_type'    => $mime,
                'file_size'    => $size,
                'completed_at' => now(),
                'expires_at'   => now()->addHours(24),
            ]);
        } catch (\Throwable $e) {
            Log::error('ProcessAllowanceExportJob failed', [
                'export_job_id' => $exportJob->id,
                'type'          => $exportJob->type,
                'error'         => $e->getMessage(),
            ]);

            $exportJob->update([
                'status'        => ExportJob::STATUS_FAILED,
                'error_message' => mb_substr($e->getMessage() ?: 'Error al generar el fichero de exportación.', 0, 300),
                'completed_at'  => now(),
            ]);
        }
    }

    protected function buildBatchPdf(ExportJob $exportJob, User $user, Team $team, array $payload, AllowancePdfComposer $pdfComposer, $disk): array
    {
        $ids = array_map('intval', $payload['ids'] ?? []);
        $isManager = $team->isManager($user);

        $activities = $team->activities()
            ->where('type', 'allowance')
            ->whereIn('id', $ids)
            ->with(['creator', 'attachments'])
            ->visibleTo($user, $isManager)
            ->get()
            ->filter(fn (Activity $a) => $user->can('view', $a))
            ->sortBy(fn (Activity $a) => data_get($a->metadata, 'travel_date') ?: $a->created_at?->format('Y-m-d'))
            ->values();

        if ($activities->isEmpty()) {
            throw new \RuntimeException('No se encontraron dietas válidas para generar el dossier.');
        }

        $includeSummary = array_key_exists('include_summary', $payload)
            ? (bool) $payload['include_summary']
            : ($activities->count() > 1);
        $includeTickets = (bool) ($payload['include_tickets'] ?? false);
        $includeAccreditations = (bool) ($payload['include_accreditations'] ?? false);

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
        $pdfBytes = Pdf::loadView('pdf.allowance-batch', [
            'entries'            => $entries,
            'includeSummary'     => $includeSummary,
            'receiptAnnexes'     => [],
            'userSettings'       => $userSettings,
            'summaryLogoDataUri' => $userSettings->logo_data_uri,
            'teamName'           => $team->name,
            'generatedBy'        => $user,
        ])->setPaper('a4', 'portrait')->output();

        if ($includeTickets || $includeAccreditations) {
            $annexItems = $this->collectComposerAttachments($activities, $includeTickets, $includeAccreditations);
            if (!empty($annexItems)) {
                $pdfBytes = $pdfComposer->appendAttachments($pdfBytes, $annexItems);
            }
        }

        $relativePath = 'exports/' . $exportJob->uuid . '.pdf';
        $disk->put($relativePath, $pdfBytes);
        unset($pdfBytes);

        $fileName = 'dossier-dietas-' . count($entries) . '-registros-' . date('Ymd-His') . '.pdf';
        return [$relativePath, $fileName, 'application/pdf'];
    }

    protected function buildReportPdf(ExportJob $exportJob, User $user, Team $team, array $payload, $disk): array
    {
        $filters = $payload['filters'] ?? [];
        $isManager = $team->isManager($user);

        $query = $team->activities()
            ->where('type', 'allowance')
            ->with(['creator', 'attachments'])
            ->visibleTo($user, $isManager);

        if (!$isManager) {
            $query->where(function ($q) use ($user) {
                $q->where('created_by_id', $user->id)
                  ->orWhereHas('assignedTo', fn ($sq) => $sq->where('users.id', $user->id));
            });
        } elseif (!empty($filters['user_id'])) {
            $uid = (int) $filters['user_id'];
            $query->where(function ($q) use ($uid) {
                $q->where('created_by_id', $uid)
                  ->orWhereHas('assignedTo', fn ($sq) => $sq->where('users.id', $uid));
            });
        }

        if (!empty($filters['status'])) {
            $query->whereJsonContains('status->value', $filters['status']);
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
            $sub = $activity->asSubtype();
            $data = $sub->getAllowanceData();
            $travelDate = !empty($data['travel_date'])
                ? Carbon::parse($data['travel_date'])
                : $activity->created_at;

            $receipts = $activity->attachments->where('category', 'receipt');
            $accreditations = $activity->attachments->where('category', 'accreditation');
            $generalAttachments = $activity->attachments->filter(fn ($a) => !in_array($a->category ?? 'attachment', ['receipt', 'accreditation'], true));

            return [
                'activity'             => $activity,
                'data'                 => $data,
                'status'               => $activity->status_value ?: 'pending',
                'travel_date_obj'      => $travelDate,
                'receipts_count'       => $receipts->count(),
                'receipts_sum'         => round((float) $receipts->sum('amount'), 2),
                'accreditations_count' => $accreditations->count(),
                'attachments_count'    => $generalAttachments->count(),
            ];
        })->filter(function ($item) use ($fromDate, $toDate) {
            if ($fromDate && $item['travel_date_obj']->lt($fromDate)) return false;
            if ($toDate && $item['travel_date_obj']->gt($toDate)) return false;
            return true;
        })->sortByDesc('travel_date_obj')->values();

        $kpis = [
            'count'            => $items->count(),
            'total_km'         => round($items->sum(fn ($i) => (float) ($i['data']['distance_km'] ?? 0)), 2),
            'total_a'          => round($items->sum(fn ($i) => (float) ($i['data']['total_a'] ?? 0)), 2),
            'total_b'          => round($items->sum(fn ($i) => (float) ($i['data']['total_b'] ?? 0)), 2),
            'total_amount'     => round($items->sum(fn ($i) => (float) ($i['data']['total_amount'] ?? 0)), 2),
            'pending_count'    => $items->where('status', 'pending')->count(),
            'pending_amount'   => round($items->where('status', 'pending')->sum(fn ($i) => (float) ($i['data']['total_amount'] ?? 0)), 2),
            'submitted_count'  => $items->where('status', 'submitted')->count(),
            'submitted_amount' => round($items->where('status', 'submitted')->sum(fn ($i) => (float) ($i['data']['total_amount'] ?? 0)), 2),
            'paid_count'       => $items->where('status', 'paid')->count(),
            'paid_amount'      => round($items->where('status', 'paid')->sum(fn ($i) => (float) ($i['data']['total_amount'] ?? 0)), 2),
        ];

        $userSettings = UserAllowanceSetting::forUser($user);
        $pdfBytes = Pdf::loadView('pdf.allowance-report', [
            'team'        => $team,
            'items'       => $items,
            'filters'     => $filters,
            'kpis'        => $kpis,
            'logoDataUri' => $userSettings->logo_data_uri,
            'entityName'  => $userSettings->entity_name ?: $team->name,
            'generatedBy' => $user,
        ])->setPaper('a4', 'landscape')->output();

        $relativePath = 'exports/' . $exportJob->uuid . '.pdf';
        $disk->put($relativePath, $pdfBytes);
        unset($pdfBytes);

        $fileName = 'informe-dietas-' . ($filters['from'] ?? 'inicio') . '-a-' . ($filters['to'] ?? date('Y-m-d')) . '.pdf';
        return [$relativePath, $fileName, 'application/pdf'];
    }

    /**
     * Escribe el JSON de lote en streaming incremental a disco (1 dieta a la vez)
     * para evitar picos de RAM cuando los adjuntos en base64 ocupan decenas de MB.
     */
    protected function buildBatchJsonStreaming(ExportJob $exportJob, User $user, Team $team, array $payload, ActivityFactory $activityFactory, $disk): array
    {
        $ids = array_map('intval', $payload['ids'] ?? []);
        $isManager = $team->isManager($user);

        $activities = $team->activities()
            ->where('type', 'allowance')
            ->whereIn('id', $ids)
            ->with(['creator', 'attachments', 'skills', 'tags'])
            ->visibleTo($user, $isManager)
            ->get()
            ->filter(fn (Activity $a) => $user->can('view', $a))
            ->sortBy(fn (Activity $a) => data_get($a->metadata, 'travel_date') ?: $a->created_at?->format('Y-m-d'))
            ->values();

        if ($activities->isEmpty()) {
            throw new \RuntimeException('No se seleccionaron dietas válidas para exportar.');
        }

        $includeTickets = array_key_exists('include_tickets', $payload) ? (bool) $payload['include_tickets'] : true;
        $includeAccreditations = array_key_exists('include_accreditations', $payload) ? (bool) $payload['include_accreditations'] : true;
        $includeAnyAtt = $includeTickets || $includeAccreditations;

        $relativePath = 'exports/' . $exportJob->uuid . '.json';
        $fullPath = $disk->path($relativePath);
        $fh = fopen($fullPath, 'wb');
        if (!$fh) {
            throw new \RuntimeException('No se pudo abrir el fichero temporal de exportación JSON.');
        }

        try {
            $count = $activities->count();
            if ($count === 1) {
                $item = $this->buildSingleJsonItem($activities->first(), $user->id, $activityFactory, $includeAnyAtt, $includeTickets, $includeAccreditations);
                fwrite($fh, json_encode($item, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $fileName = 'dieta-' . Str::slug($activities->first()->title) . '-' . date('Ymd-His') . '.json';
            } else {
                $header = "{\n"
                    . '  "$schema": "https://sientia.com/schemas/activity-batch-v2.json",' . "\n"
                    . '  "version": "sientia_activity_batch_v2",' . "\n"
                    . '  "exported_at": ' . json_encode(now()->toIso8601String()) . ",\n"
                    . '  "team_name": ' . json_encode($team->name, JSON_UNESCAPED_UNICODE) . ",\n"
                    . '  "count": ' . $count . ",\n"
                    . '  "activities": [' . "\n";
                fwrite($fh, $header);

                foreach ($activities as $idx => $act) {
                    $item = $this->buildSingleJsonItem($act, $user->id, $activityFactory, $includeAnyAtt, $includeTickets, $includeAccreditations);
                    $chunk = json_encode($item, JSON_UNESCAPED_UNICODE);
                    fwrite($fh, ($idx > 0 ? ",\n" : '') . '    ' . $chunk);
                    unset($item, $chunk);
                }

                fwrite($fh, "\n  ]\n}\n");
                $fileName = 'dietas-lote-' . $count . '-' . date('Ymd-His') . '.json';
            }
        } finally {
            fclose($fh);
        }

        return [$relativePath, $fileName, 'application/json; charset=UTF-8'];
    }

    protected function buildSingleJsonItem(Activity $act, int $userId, ActivityFactory $activityFactory, bool $includeAnyAtt, bool $includeTickets, bool $includeAccreditations): array
    {
        $item = $activityFactory->exportToJson($act, false, $userId, $includeAnyAtt);
        if (!empty($item['attachments'])) {
            $item['attachments'] = array_values(array_filter($item['attachments'], function ($att) use ($includeTickets, $includeAccreditations) {
                $cat = $att['category'] ?? 'attachment';
                if ($cat === 'receipt') return $includeTickets;
                if ($cat === 'accreditation') return $includeAccreditations;
                return true;
            }));
            if (empty($item['attachments'])) {
                unset($item['attachments']);
            }
        }
        return $item;
    }

    protected function collectComposerAttachments($activities, bool $includeTickets, bool $includeAccreditations): array
    {
        $items = [];
        $receiptTypes = AllowanceActivity::RECEIPT_TYPES;
        $accreditationTypes = AllowanceActivity::ACCREDITATION_TYPES;

        foreach ($activities as $act) {
            if ($includeTickets) {
                foreach ($act->attachments->where('category', 'receipt') as $att) {
                    $items[] = [
                        'section'         => 'receipt',
                        'allowance_title' => $act->title,
                        'label'           => $att->label ?: $att->file_name,
                        'type_label'      => $receiptTypes[$att->receipt_type] ?? 'Ticket / Justificante',
                        'amount'          => $att->amount !== null ? (float) $att->amount : null,
                        'is_image'        => $att->isImage(),
                        'is_pdf'          => $att->isPdf(),
                        'disk'            => $att->disk,
                        'file_path'       => $att->file_path,
                        'mime_type'       => $att->mime_type,
                    ];
                }
            }
            if ($includeAccreditations) {
                foreach ($act->attachments->where('category', 'accreditation') as $att) {
                    $items[] = [
                        'section'         => 'accreditation',
                        'allowance_title' => $act->title,
                        'label'           => $att->label ?: $att->file_name,
                        'type_label'      => $accreditationTypes[$att->receipt_type] ?? 'Documento acreditativo',
                        'amount'          => null,
                        'is_image'        => $att->isImage(),
                        'is_pdf'          => $att->isPdf(),
                        'disk'            => $att->disk,
                        'file_path'       => $att->file_path,
                        'mime_type'       => $att->mime_type,
                    ];
                }
            }
        }

        return $items;
    }
}
