<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Jobs;

use App\Models\User;
use App\Models\UserAllowanceSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SyncAllowanceSettingsWithCth implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public static bool $suppressOutbound = false;

    public int $userId;

    public function __construct(int $userId)
    {
        $this->userId = $userId;
    }

    public function handle(): void
    {
        if (self::$suppressOutbound) {
            return;
        }

        $user = User::find($this->userId);
        if (!$user || !$user->sync_with_cth) {
            return;
        }

        $setting = UserAllowanceSetting::where('user_id', $user->id)->first();
        if (!$setting) {
            return;
        }

        $apiUrl = rtrim((string) ($user->cth_api_url ?: config('services.cth.url')), '/');
        $secret = $user->cth_api_token ?: config('services.cth.secret');
        if (!$apiUrl || !$secret) {
            return;
        }

        $data = $setting->only([
            'entity_name', 'municipality', 'default_origin_address', 'beneficiary_treatment', 'beneficiary_name_default',
            'beneficiary_role_default', 'authorizer_treatment', 'authorizer_name', 'authorizer_role',
            'left_signature_label', 'right_signature_label', 'default_vehicle_plate',
            'km_rate', 'half_diet_rate', 'full_diet_rate', 'overnight_rate',
        ]);

        if ($setting->logo_path && Storage::disk('public')->exists($setting->logo_path)) {
            $data['logo_base64'] = base64_encode(Storage::disk('public')->get($setting->logo_path));
            $data['logo_ext'] = pathinfo($setting->logo_path, PATHINFO_EXTENSION) ?: 'png';
        } else {
            $data['remove_logo'] = true;
        }

        try {
            Http::timeout(10)
                ->withHeaders(['X-S2S-Secret' => $secret])
                ->withToken($secret)
                ->acceptJson()
                ->post($apiUrl . '/api/s2s/sync-allowance-settings', [
                    'origin'   => 'mtx',
                    'email'    => $user->email,
                    'settings' => $data,
                ]);
        } catch (\Throwable $e) {
            Log::error('SyncAllowanceSettingsWithCth exception: ' . $e->getMessage());
        }
    }
}
