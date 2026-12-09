<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Models\Activities;

use App\Contracts\ExportableActivityInterface;
use App\Models\Activity;
use App\Models\UserAllowanceSetting;

/**
 * Subtipo: Dietas y desplazamientos
 *
 * Gestiona viajes oficiales, congresos y comisiones de servicio:
 * - Gastos por desplazamiento (vehículo propio km × €/km, transporte público, otros) -> TOTAL A)
 * - Dietas (Media Dieta, Dieta Entera, Pernoctar) -> TOTAL B)
 * - Total a indemnizar A) + B)
 * - Tickets/justificantes diferenciados de adjuntos generales
 * - Estados: pending (Pendiente), submitted (Presentada), paid (Cobrada), cancelled (Anulada)
 */
class AllowanceActivity extends Activity implements ExportableActivityInterface
{
    public const STATUSES = ['pending', 'submitted', 'paid', 'cancelled'];

    public const STATUS_LABELS = [
        'pending'   => 'Pendiente',
        'submitted' => 'Presentada',
        'paid'      => 'Cobrada',
        'cancelled' => 'Anulada',
    ];

    public static function normalizeStatus(?string $status): string
    {
        return in_array($status, self::STATUSES, true) ? $status : 'pending';
    }

    public const RECEIPT_TYPES = [
        'fuel'        => 'Combustible / Kilometraje',
        'toll'        => 'Peaje',
        'parking'     => 'Aparcamiento',
        'transport'   => 'Billete transporte público',
        'meal'        => 'Manutención / Comida',
        'lodging'     => 'Alojamiento / Hotel',
        'registration'=> 'Inscripción / Congreso',
        'attendance'  => 'Justificante de asistencia',
        'other'       => 'Otro justificante',
    ];

    public const ACCREDITATION_TYPES = [
        'minutes'     => 'Acta de reunión / sesión',
        'certificate' => 'Certificado de asistencia',
        'diploma'     => 'Título / Diploma (congreso, curso)',
        'summons'     => 'Convocatoria / Orden del día',
        'resolution'  => 'Resolución / Comisión de servicio',
        'other_doc'   => 'Otro documento acreditativo',
    ];

    protected static function booted(): void
    {
        static::creating(fn(self $m) => $m->type = 'allowance');
    }

    /**
     * Resuelve las fechas canónicas de inicio (scheduled_date) y fin (due_date)
     * a partir de travel_date, travel_end_date y travel_schedule de metadata.
     *
     * @return array{scheduled_date: ?\Carbon\Carbon, due_date: ?\Carbon\Carbon}
     */
    public static function resolveScheduleDates(array $meta): array
    {
        if (empty($meta['travel_date'])) {
            return ['scheduled_date' => null, 'due_date' => null];
        }

        try {
            $start = \Carbon\Carbon::parse($meta['travel_date']);
        } catch (\Throwable) {
            return ['scheduled_date' => null, 'due_date' => null];
        }

        $end = null;
        if (!empty($meta['travel_end_date'])) {
            try {
                $end = \Carbon\Carbon::parse($meta['travel_end_date']);
            } catch (\Throwable) {
                $end = $start->copy();
            }
        }

        $schedule = (string) ($meta['travel_schedule'] ?? '');
        if (preg_match_all('/\b(\d{1,2}):(\d{2})\b/', $schedule, $hm) && !empty($hm[0])) {
            $start->setTime(min(23, (int) $hm[1][0]), min(59, (int) $hm[2][0]));
            if (count($hm[0]) >= 2) {
                $end = ($end ?? $start->copy())->setTime(min(23, (int) $hm[1][1]), min(59, (int) $hm[2][1]));
            } elseif ($end) {
                $end->setTime(23, 59);
            }
        } else {
            $start->setTime(9, 0);
            if ($end) {
                $end->setTime(18, 0);
            }
        }

        if ($end && $end->lt($start)) {
            $end = $start->copy()->addHour();
        }

        return [
            'scheduled_date' => $start,
            'due_date'       => $end,
        ];
    }

    /**
     * Calcula y normaliza los importes del bloque A, bloque B y total A+B en el array metadata.
     */
    public static function normalizeMetadataTotals(array $meta, ?UserAllowanceSetting $defaults = null): array
    {
        $kmRate        = isset($meta['km_rate']) && $meta['km_rate'] !== '' ? (float) $meta['km_rate'] : (float) ($defaults->km_rate ?? 0.26);
        $halfDietRate  = isset($meta['half_diet_rate']) && $meta['half_diet_rate'] !== '' ? (float) $meta['half_diet_rate'] : (float) ($defaults->half_diet_rate ?? 20.42);
        $fullDietRate  = isset($meta['full_diet_rate']) && $meta['full_diet_rate'] !== '' ? (float) $meta['full_diet_rate'] : (float) ($defaults->full_diet_rate ?? 40.82);
        $overnightRate = isset($meta['overnight_rate']) && $meta['overnight_rate'] !== '' ? (float) $meta['overnight_rate'] : (float) ($defaults->overnight_rate ?? 64.27);

        $distanceKm      = max(0, (float) ($meta['distance_km'] ?? 0));
        $ownVehicleTotal = round($distanceKm * $kmRate, 2);
        $publicTransport = max(0, round((float) ($meta['public_transport_amount'] ?? 0), 2));
        $otherTravel     = max(0, round((float) ($meta['other_travel_amount'] ?? 0), 2));
        $totalA          = round($ownVehicleTotal + $publicTransport + $otherTravel, 2);

        $hasAllowanceRight = array_key_exists('has_allowance_right', $meta)
            ? filter_var($meta['has_allowance_right'], FILTER_VALIDATE_BOOLEAN)
            : true;

        $halfDays      = $hasAllowanceRight ? max(0, (float) ($meta['half_diet_days'] ?? 0)) : 0.0;
        $fullDays      = $hasAllowanceRight ? max(0, (float) ($meta['full_diet_days'] ?? 0)) : 0.0;
        $overnightDays = $hasAllowanceRight ? max(0, (float) ($meta['overnight_days'] ?? 0)) : 0.0;

        $halfTotal      = round($halfDays * $halfDietRate, 2);
        $fullTotal      = round($fullDays * $fullDietRate, 2);
        $overnightTotal = round($overnightDays * $overnightRate, 2);
        $totalB         = round($halfTotal + $fullTotal + $overnightTotal, 2);

        $totalAmount = round($totalA + $totalB, 2);

        return array_merge($meta, [
            'distance_km'             => $distanceKm,
            'km_rate'                 => $kmRate,
            'own_vehicle_total'       => $ownVehicleTotal,
            'public_transport_amount' => $publicTransport,
            'other_travel_amount'     => $otherTravel,
            'total_a'                 => $totalA,
            'has_allowance_right'     => $hasAllowanceRight,
            'half_diet_days'          => $halfDays,
            'half_diet_rate'          => $halfDietRate,
            'half_diet_total'         => $halfTotal,
            'full_diet_days'          => $fullDays,
            'full_diet_rate'          => $fullDietRate,
            'full_diet_total'         => $fullTotal,
            'overnight_days'          => $overnightDays,
            'overnight_rate'          => $overnightRate,
            'overnight_total'         => $overnightTotal,
            'total_b'                 => $totalB,
            'total_amount'            => $totalAmount,
        ]);
    }

    public function getAllowanceData(): array
    {
        $owner = $this->creator ?? auth()->user();
        $defaults = UserAllowanceSetting::forUser($owner);
        $meta = self::normalizeMetadataTotals($this->metadata ?? [], $defaults);

        return array_merge([
            'entity_name'           => $meta['entity_name'] ?? $defaults->entity_name ?? $this->team?->name ?? '',
            'municipality'          => $meta['municipality'] ?? $defaults->municipality ?? '',
            'beneficiary_treatment' => $meta['beneficiary_treatment'] ?? $defaults->beneficiary_treatment ?? 'D.',
            'beneficiary_name'      => $meta['beneficiary_name'] ?? $defaults->beneficiary_name_default ?? $owner?->name ?? '',
            'beneficiary_role'      => $meta['beneficiary_role'] ?? $defaults->beneficiary_role_default ?? 'Concejal/Funcionario/Personal municipal',
            'authorizer_treatment'  => $meta['authorizer_treatment'] ?? $defaults->authorizer_treatment ?? 'D./Dña.',
            'authorizer_name'       => $meta['authorizer_name'] ?? $defaults->authorizer_name ?? '',
            'authorizer_role'       => $meta['authorizer_role'] ?? $defaults->authorizer_role ?? '',
            'left_signature_label'  => $meta['left_signature_label'] ?? $defaults->left_signature_label ?? 'EL/LA RESPONSABLE',
            'right_signature_label' => $meta['right_signature_label'] ?? $defaults->right_signature_label ?? 'El CONCEJAL O FUNCIONARIO.',
            'destination'           => $meta['destination'] ?? '',
            'travel_date'           => $meta['travel_date'] ?? ($this->scheduled_date?->format('Y-m-d') ?? $this->created_at?->format('Y-m-d')),
            'travel_end_date'       => $meta['travel_end_date'] ?? null,
            'travel_schedule'       => $meta['travel_schedule'] ?? '',
            'issue_date'            => $meta['issue_date'] ?? now()->format('Y-m-d'),
            'vehicle_plate'         => $meta['vehicle_plate'] ?? $defaults->default_vehicle_plate ?? '',
            'submitted_at'          => $meta['submitted_at'] ?? null,
            'paid_at'               => $meta['paid_at'] ?? null,
        ], $meta);
    }

    // ─── Implementación de ExportableActivityInterface ────────────────────────
    use \App\Traits\HandlesActivitySpecs;

    public static function getSpecsSchema(): array
    {
        return [
            'destination'             => 'string|nullable',
            'travel_date'             => 'string|nullable',
            'travel_end_date'         => 'string|nullable',
            'travel_schedule'         => 'string|nullable',
            'issue_date'              => 'string|nullable',
            'beneficiary_treatment'   => 'string|nullable',
            'beneficiary_name'        => 'string|nullable',
            'beneficiary_role'        => 'string|nullable',
            'authorizer_treatment'    => 'string|nullable',
            'authorizer_name'         => 'string|nullable',
            'authorizer_role'         => 'string|nullable',
            'entity_name'             => 'string|nullable',
            'municipality'            => 'string|nullable',
            'left_signature_label'    => 'string|nullable',
            'right_signature_label'   => 'string|nullable',
            'distance_km'             => 'numeric|nullable',
            'km_rate'                 => 'numeric|nullable',
            'vehicle_plate'           => 'string|nullable',
            'own_vehicle_total'       => 'numeric|nullable',
            'public_transport_amount' => 'numeric|nullable',
            'other_travel_amount'     => 'numeric|nullable',
            'total_a'                 => 'numeric|nullable',
            'has_allowance_right'     => 'boolean|nullable',
            'half_diet_days'          => 'numeric|nullable',
            'half_diet_rate'          => 'numeric|nullable',
            'half_diet_total'         => 'numeric|nullable',
            'full_diet_days'          => 'numeric|nullable',
            'full_diet_rate'          => 'numeric|nullable',
            'full_diet_total'         => 'numeric|nullable',
            'overnight_days'          => 'numeric|nullable',
            'overnight_rate'          => 'numeric|nullable',
            'overnight_total'         => 'numeric|nullable',
            'total_b'                 => 'numeric|nullable',
            'total_amount'            => 'numeric|nullable',
            'submitted_at'            => 'string|nullable',
            'paid_at'                 => 'string|nullable',
        ];
    }
}
