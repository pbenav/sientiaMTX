<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SyncAllowanceSettingsWithCth;
use App\Jobs\SyncAllowanceWithCth;
use App\Models\Activity;
use App\Models\Activities\AllowanceActivity;
use App\Models\ActivityAttachment;
use App\Models\Team;
use App\Models\User;
use App\Models\UserAllowanceSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Receptor S2S (CTH -> MTX) para sincronización bidireccional de Dietas y Desplazamientos.
 */
class S2SAllowanceSyncController extends Controller
{
    protected function authenticateUser(Request $request): array
    {
        $email = $request->input('email');
        $user = $email ? User::where('email', $email)->first() : null;

        if (!$user || !$user->sync_with_cth) {
            return [null, response()->json(['message' => 'User not found or sync disabled'], 404)];
        }

        $receivedSecret = $request->header('X-S2S-Secret') ?: $request->bearerToken();
        $globalSecret = config('services.cth.secret');
        $userSecret = $user->cth_api_token;

        $isValid = ($globalSecret && $receivedSecret === $globalSecret)
            || ($userSecret && $receivedSecret === $userSecret);

        if (!$isValid) {
            return [null, response()->json(['message' => 'Unauthorized'], 401)];
        }

        return [$user, null];
    }

    public function syncAllowance(Request $request)
    {
        [$user, $errorResponse] = $this->authenticateUser($request);
        if ($errorResponse) {
            return $errorResponse;
        }

        $action = $request->input('action', 'upsert');
        $uuid = $request->input('uuid') ?: $request->input('allowance.uuid');
        if (!$uuid) {
            return response()->json(['message' => 'Missing uuid'], 422);
        }

        SyncAllowanceWithCth::$suppressOutbound = true;
        try {
            if ($action === 'delete') {
                $existing = Activity::where('uuid', $uuid)->where('type', 'allowance')->first();
                if ($existing) {
                    $existing->delete();
                }
                return response()->json(['success' => true, 'action' => 'deleted']);
            }

            $payload = $request->input('allowance', []);
            if (empty($payload) || empty($payload['title'])) {
                return response()->json(['message' => 'Invalid allowance payload'], 422);
            }

            $activity = DB::transaction(function () use ($user, $uuid, $payload) {
                $activity = Activity::withTrashed()->where('uuid', $uuid)->where('type', 'allowance')->first();

                if ($activity && $activity->trashed()) {
                    $activity->restore();
                }

                if (!$activity) {
                    // Buscar equipo coincidente por nombre o primer equipo del usuario
                    $team = null;
                    if (!empty($payload['team_name'])) {
                        $team = $user->teams()->where('name', $payload['team_name'])->first();
                    }
                    if (!$team) {
                        $team = $user->teams()->first() ?? Team::where('user_id', $user->id)->first();
                    }
                    if (!$team) {
                        throw new \RuntimeException('No target team available for user in MTX');
                    }

                    $activity = new AllowanceActivity();
                    $activity->uuid = $uuid;
                    $activity->team_id = $team->id;
                    $activity->created_by_id = $user->id;
                    $activity->type = 'allowance';
                    $activity->visibility = 'private';
                    $activity->priority = 'medium';
                }

                $statusVal = in_array($payload['status'] ?? 'pending', AllowanceActivity::STATUSES, true)
                    ? $payload['status']
                    : 'pending';

                $progress = match ($statusVal) {
                    'paid', 'cancelled' => 100,
                    'submitted'         => 50,
                    default             => 0,
                };

                $defaults = UserAllowanceSetting::forUser($user);
                $meta = AllowanceActivity::normalizeMetadataTotals(array_merge($activity->metadata ?? [], [
                    'destination'             => $payload['destination'] ?? null,
                    'travel_date'             => $payload['travel_date'] ?? null,
                    'travel_end_date'         => $payload['travel_end_date'] ?? null,
                    'travel_schedule'         => $payload['travel_schedule'] ?? null,
                    'issue_date'              => $payload['issue_date'] ?? null,
                    'beneficiary_treatment'   => $payload['beneficiary_treatment'] ?? 'D.',
                    'beneficiary_name'        => $payload['beneficiary_name'] ?? null,
                    'beneficiary_role'        => $payload['beneficiary_role'] ?? null,
                    'authorizer_treatment'    => $payload['authorizer_treatment'] ?? null,
                    'authorizer_name'         => $payload['authorizer_name'] ?? null,
                    'authorizer_role'         => $payload['authorizer_role'] ?? null,
                    'entity_name'             => $payload['entity_name'] ?? null,
                    'municipality'            => $payload['municipality'] ?? null,
                    'left_signature_label'    => $payload['left_signature_label'] ?? null,
                    'right_signature_label'   => $payload['right_signature_label'] ?? null,
                    'distance_km'             => $payload['distance_km'] ?? 0,
                    'km_rate'                 => $payload['km_rate'] ?? $defaults->km_rate,
                    'vehicle_plate'           => $payload['vehicle_plate'] ?? null,
                    'public_transport_amount' => $payload['public_transport_amount'] ?? 0,
                    'other_travel_amount'     => $payload['other_travel_amount'] ?? 0,
                    'has_allowance_right'     => $payload['has_allowance_right'] ?? true,
                    'half_diet_days'          => $payload['half_diet_days'] ?? 0,
                    'half_diet_rate'          => $payload['half_diet_rate'] ?? $defaults->half_diet_rate,
                    'full_diet_days'          => $payload['full_diet_days'] ?? 0,
                    'full_diet_rate'          => $payload['full_diet_rate'] ?? $defaults->full_diet_rate,
                    'overnight_days'          => $payload['overnight_days'] ?? 0,
                    'overnight_rate'          => $payload['overnight_rate'] ?? $defaults->overnight_rate,
                    'submitted_at'            => $payload['submitted_at'] ?? null,
                    'paid_at'                 => $payload['paid_at'] ?? null,
                    'cth_synced_at'           => now()->toIso8601String(),
                ]), $defaults);

                $activity->title = $payload['title'];
                $activity->description = $payload['description'] ?? null;
                $activity->status = ['value' => $statusVal];
                $activity->progress_percentage = $progress;
                $activity->scheduled_date = !empty($payload['travel_date']) ? \Carbon\Carbon::parse($payload['travel_date']) : $activity->scheduled_date;
                $activity->metadata = $meta;
                $activity->save();

                if (method_exists($activity, 'syncKanbanColumn')) {
                    $activity->syncKanbanColumn();
                }

                // Reconciliar tickets y adjuntos por UUID
                if (isset($payload['attachments']) && is_array($payload['attachments'])) {
                    $incomingUuids = [];
                    foreach ($payload['attachments'] as $attData) {
                        $attUuid = $attData['uuid'] ?? null;
                        if (!$attUuid) continue;
                        $incomingUuids[] = $attUuid;

                        $existingAtt = ActivityAttachment::withTrashed()
                            ->where('activity_id', $activity->id)
                            ->where('uuid', $attUuid)
                            ->first();

                        if ($existingAtt) {
                            if ($existingAtt->trashed()) {
                                $existingAtt->restore();
                            }
                            $cat = in_array($attData['category'] ?? 'attachment', ['receipt', 'accreditation', 'attachment'], true)
                                ? $attData['category']
                                : 'attachment';
                            $existingAtt->update([
                                'category'     => $cat,
                                'receipt_type' => $attData['receipt_type'] ?? null,
                                'amount'       => $attData['amount'] ?? null,
                                'label'        => $attData['label'] ?? null,
                            ]);
                            continue;
                        }

                        if (!empty($attData['content_base64'])) {
                            $binary = base64_decode($attData['content_base64'], true);
                            if ($binary === false) continue;

                            $ext = pathinfo($attData['file_name'] ?? 'file.bin', PATHINFO_EXTENSION);
                            $storedName = Str::uuid()->toString() . ($ext ? '.' . $ext : '');
                            $storedPath = "activities/{$activity->id}/{$storedName}";
                            Storage::disk('local')->put($storedPath, $binary);

                            $cat = in_array($attData['category'] ?? 'attachment', ['receipt', 'accreditation', 'attachment'], true)
                                ? $attData['category']
                                : 'attachment';
                            ActivityAttachment::create([
                                'uuid'           => $attUuid,
                                'activity_id'    => $activity->id,
                                'uploaded_by_id' => $user->id,
                                'file_name'      => $attData['file_name'] ?? $storedName,
                                'file_path'      => $storedPath,
                                'disk'           => 'local',
                                'mime_type'      => $attData['mime_type'] ?? 'application/octet-stream',
                                'file_size'      => strlen($binary),
                                'label'          => $attData['label'] ?? null,
                                'category'       => $cat,
                                'receipt_type'   => $attData['receipt_type'] ?? null,
                                'amount'         => $attData['amount'] ?? null,
                                'sha256'         => $attData['sha256'] ?? hash('sha256', $binary),
                            ]);
                        }
                    }

                    // Borrar adjuntos eliminados en el origen (solo locales, respetando Google Drive)
                    $activity->attachments()
                        ->where('disk', '!=', 'google_drive')
                        ->whereNotIn('uuid', $incomingUuids)
                        ->get()
                        ->each(function (ActivityAttachment $old) {
                            if (Storage::disk($old->disk)->exists($old->file_path)) {
                                Storage::disk($old->disk)->delete($old->file_path);
                            }
                            $old->delete();
                        });
                }

                return $activity;
            });

            return response()->json(['success' => true, 'activity_id' => $activity->id, 'uuid' => $activity->uuid]);
        } catch (\Throwable $e) {
            Log::error('MTX S2S syncAllowance error: ' . $e->getMessage());
            return response()->json(['message' => 'Sync error: ' . $e->getMessage()], 500);
        } finally {
            SyncAllowanceWithCth::$suppressOutbound = false;
        }
    }

    public function syncSettings(Request $request)
    {
        [$user, $errorResponse] = $this->authenticateUser($request);
        if ($errorResponse) {
            return $errorResponse;
        }

        $settingsData = $request->input('settings', []);
        if (!is_array($settingsData)) {
            return response()->json(['message' => 'Invalid settings'], 422);
        }

        SyncAllowanceSettingsWithCth::$suppressOutbound = true;
        try {
            $setting = UserAllowanceSetting::firstOrNew(['user_id' => $user->id]);
            $setting->fill(collect($settingsData)->only([
                'entity_name', 'municipality', 'default_origin_address', 'beneficiary_treatment', 'beneficiary_name_default',
                'beneficiary_role_default', 'authorizer_treatment', 'authorizer_name', 'authorizer_role',
                'left_signature_label', 'right_signature_label', 'default_vehicle_plate',
                'km_rate', 'half_diet_rate', 'full_diet_rate', 'overnight_rate',
            ])->toArray());

            if (!empty($settingsData['remove_logo']) && $setting->logo_path) {
                Storage::disk('public')->delete($setting->logo_path);
                $setting->logo_path = null;
            } elseif (!empty($settingsData['logo_base64'])) {
                $binary = base64_decode($settingsData['logo_base64'], true);
                if ($binary !== false) {
                    $ext = preg_replace('/[^a-zA-Z0-9]/', '', (string) ($settingsData['logo_ext'] ?? 'png')) ?: 'png';
                    $path = "allowance_logos/user_{$user->id}/logo.{$ext}";
                    Storage::disk('public')->put($path, $binary);
                    $setting->logo_path = $path;
                }
            }

            $setting->user_id = $user->id;
            $setting->save();

            return response()->json(['success' => true]);
        } finally {
            SyncAllowanceSettingsWithCth::$suppressOutbound = false;
        }
    }
}
