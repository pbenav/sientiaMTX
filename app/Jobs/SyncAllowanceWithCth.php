<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Jobs;

use App\Models\Activity;
use App\Models\Activities\AllowanceActivity;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SyncAllowanceWithCth implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public static bool $suppressOutbound = false;

    public ?int $activityId;
    public string $action; // upsert | delete
    public ?string $uuid;
    public ?string $userEmail;

    public function __construct(?int $activityId, string $action = 'upsert', ?string $uuid = null, ?string $userEmail = null)
    {
        $this->activityId = $activityId;
        $this->action     = $action;
        $this->uuid       = $uuid;
        $this->userEmail  = $userEmail;
    }

    public function handle(): void
    {
        if (self::$suppressOutbound) {
            return;
        }

        $activity = $this->activityId ? Activity::with(['creator', 'attachments', 'team'])->find($this->activityId) : null;

        if ($this->action === 'upsert') {
            if (!$activity || $activity->type !== 'allowance') {
                return;
            }
            $user = $activity->creator;
            $uuid = $activity->uuid;
        } else {
            $user = $this->userEmail ? User::where('email', $this->userEmail)->first() : null;
            $uuid = $this->uuid;
        }

        if (!$user || !$user->sync_with_cth || !$uuid) {
            return;
        }

        $apiUrl = rtrim((string) ($user->cth_api_url ?: config('services.cth.url')), '/');
        $secret = $user->cth_api_token ?: config('services.cth.secret');

        if (!$apiUrl || !$secret) {
            return;
        }

        $payload = [
            'origin' => 'mtx',
            'action' => $this->action,
            'email'  => $user->email,
            'uuid'   => $uuid,
        ];

        if ($this->action === 'upsert' && $activity) {
            /** @var AllowanceActivity $sub */
            $sub = $activity->asSubtype();
            $d = $sub->getAllowanceData();

            $attachmentsPayload = [];
            foreach ($activity->attachments as $att) {
                $item = [
                    'uuid'         => $att->uuid,
                    'category'     => $att->category ?: 'attachment',
                    'receipt_type' => $att->receipt_type,
                    'amount'       => $att->amount !== null ? (float) $att->amount : null,
                    'file_name'    => $att->file_name,
                    'mime_type'    => $att->mime_type,
                    'file_size'    => (int) $att->file_size,
                    'label'        => $att->label,
                    'sha256'       => $att->sha256,
                ];

                if ($att->disk !== 'google_drive' && $att->file_size <= 5 * 1024 * 1024 && Storage::disk($att->disk)->exists($att->file_path)) {
                    $raw = Storage::disk($att->disk)->get($att->file_path);
                    $item['sha256'] = $item['sha256'] ?: hash('sha256', $raw);
                    $item['content_base64'] = base64_encode($raw);
                }

                $attachmentsPayload[] = $item;
            }

            $payload['allowance'] = [
                'uuid'                    => $activity->uuid,
                'team_name'               => $activity->team?->name,
                'title'                   => $activity->title,
                'description'             => $activity->description,
                'destination'             => $d['destination'] ?? null,
                'travel_date'             => $d['travel_date'] ?? null,
                'travel_end_date'         => $d['travel_end_date'] ?? null,
                'travel_schedule'         => $d['travel_schedule'] ?? null,
                'issue_date'              => $d['issue_date'] ?? null,
                'beneficiary_treatment'   => $d['beneficiary_treatment'] ?? 'D.',
                'beneficiary_name'        => $d['beneficiary_name'] ?? null,
                'beneficiary_role'        => $d['beneficiary_role'] ?? null,
                'authorizer_treatment'    => $d['authorizer_treatment'] ?? null,
                'authorizer_name'         => $d['authorizer_name'] ?? null,
                'authorizer_role'         => $d['authorizer_role'] ?? null,
                'entity_name'             => $d['entity_name'] ?? null,
                'municipality'            => $d['municipality'] ?? null,
                'left_signature_label'    => $d['left_signature_label'] ?? null,
                'right_signature_label'   => $d['right_signature_label'] ?? null,
                'distance_km'             => (float) ($d['distance_km'] ?? 0),
                'km_rate'                 => (float) ($d['km_rate'] ?? 0.26),
                'vehicle_plate'           => $d['vehicle_plate'] ?? null,
                'public_transport_amount' => (float) ($d['public_transport_amount'] ?? 0),
                'other_travel_amount'     => (float) ($d['other_travel_amount'] ?? 0),
                'has_allowance_right'     => (bool) ($d['has_allowance_right'] ?? true),
                'half_diet_days'          => (float) ($d['half_diet_days'] ?? 0),
                'half_diet_rate'          => (float) ($d['half_diet_rate'] ?? 20.42),
                'full_diet_days'          => (float) ($d['full_diet_days'] ?? 0),
                'full_diet_rate'          => (float) ($d['full_diet_rate'] ?? 40.82),
                'overnight_days'          => (float) ($d['overnight_days'] ?? 0),
                'overnight_rate'          => (float) ($d['overnight_rate'] ?? 64.27),
                'status'                  => $activity->status_value ?: 'pending',
                'submitted_at'            => $d['submitted_at'] ?? null,
                'paid_at'                 => $d['paid_at'] ?? null,
                'attachments'             => $attachmentsPayload,
            ];
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(['X-S2S-Secret' => $secret])
                ->withToken($secret)
                ->acceptJson()
                ->post($apiUrl . '/api/s2s/sync-allowance', $payload);

            if ($response->successful() && $activity) {
                $meta = $activity->metadata ?? [];
                $meta['cth_synced_at'] = now()->toIso8601String();
                $activity->metadata = $meta;
                $activity->saveQuietly();
            } elseif (!$response->successful()) {
                Log::warning('SyncAllowanceWithCth failed', [
                    'uuid'   => $uuid,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('SyncAllowanceWithCth exception: ' . $e->getMessage(), ['uuid' => $uuid]);
        }
    }
}
