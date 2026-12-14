<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class LecturerAvailability
{
    /**
     * Validation rules for weekly or date-scoped lecturer availability payloads.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'ketersediaan_waktu' => ['nullable', 'array', 'max:50'],
            'ketersediaan_waktu.*.hari' => ['nullable', 'integer', 'between:1,7'],
            'ketersediaan_waktu.*.tanggal' => ['nullable', 'date_format:Y-m-d'],
            'ketersediaan_waktu.*.jam_mulai' => ['required_with:ketersediaan_waktu.*', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'ketersediaan_waktu.*.jam_selesai' => ['required_with:ketersediaan_waktu.*', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
        ];
    }

    /**
     * Normalize stored or request availability windows; null means available for every slot.
     *
     * @return list<array<string, int|string>>|null
     */
    public static function normalize(mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }
        if (! is_array($raw)) {
            return [];
        }

        $items = [];
        $seen = [];
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $mulai = self::normalizeTime($entry['jam_mulai'] ?? null);
            $selesai = self::normalizeTime($entry['jam_selesai'] ?? null);
            if ($mulai === null || $selesai === null || $mulai >= $selesai) {
                continue;
            }

            $hari = isset($entry['hari']) && is_numeric($entry['hari']) ? (int) $entry['hari'] : null;
            $tanggal = isset($entry['tanggal']) && is_string($entry['tanggal']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $entry['tanggal'])
                ? $entry['tanggal']
                : null;

            if ($hari !== null && $hari >= 1 && $hari <= 7) {
                $key = "h:{$hari}:{$mulai}-{$selesai}";
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $items[] = ['hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai];
                }
            } elseif ($tanggal !== null) {
                $key = "d:{$tanggal}:{$mulai}-{$selesai}";
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $items[] = ['tanggal' => $tanggal, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai];
                }
            }
        }

        usort($items, fn (array $a, array $b) => [
            (string) ($a['tanggal'] ?? ''),
            (int) ($a['hari'] ?? 0),
            (string) $a['jam_mulai'],
        ] <=> [
            (string) ($b['tanggal'] ?? ''),
            (int) ($b['hari'] ?? 0),
            (string) $b['jam_mulai'],
        ]);

        return $items;
    }

    /**
     * Expand stored availability rules to concrete period slots for ScheduleOptimizer.
     * Returns null when the lecturer has not restricted availability (available for all slots).
     *
     * @param  array<int, array<string, mixed>>|null  $windows
     * @param  array<int, array<string, mixed>>  $slots
     * @return list<array{tanggal: string, jam_mulai: string, jam_selesai: string}>|null
     */
    public static function forSlots(?array $windows, array $slots): ?array
    {
        if ($windows === null) {
            return null;
        }

        $normalized = self::normalize($windows) ?? [];
        $matched = [];
        foreach ($slots as $slot) {
            $tanggal = isset($slot['tanggal']) ? (string) $slot['tanggal'] : '';
            $mulai = self::normalizeTime($slot['jam_mulai'] ?? null);
            $selesai = self::normalizeTime($slot['jam_selesai'] ?? null);
            if ($tanggal === '' || $mulai === null || $selesai === null) {
                continue;
            }
            $dayOfWeek = Carbon::parse($tanggal)->dayOfWeekIso;
            foreach ($normalized as $window) {
                $matchesDay = isset($window['hari']) && (int) $window['hari'] === $dayOfWeek;
                $matchesDate = isset($window['tanggal']) && (string) $window['tanggal'] === $tanggal;
                if (($matchesDay || $matchesDate) && (string) $window['jam_mulai'] <= $mulai && (string) $window['jam_selesai'] >= $selesai) {
                    $matched[] = [
                        'tanggal' => $tanggal,
                        'jam_mulai' => $mulai,
                        'jam_selesai' => $selesai,
                    ];
                    break;
                }
            }
        }

        return $matched;
    }

    /**
     * Check whether a lecturer is available for a single date/time slot.
     *
     * @param  array<int, array<string, mixed>>|null  $windows
     * @param  array<string, mixed>  $slot
     */
    public static function isAvailableForSlot(?array $windows, array $slot): bool
    {
        $matched = self::forSlots($windows, [$slot]);

        return $matched === null || $matched !== [];
    }

    private static function normalizeTime(mixed $time): ?string
    {
        if (! is_string($time)) {
            return null;
        }
        $trimmed = trim($time);
        if (preg_match('/^(\d{2}):(\d{2})$/', $trimmed, $m)) {
            return "{$m[1]}:{$m[2]}:00";
        }
        if (preg_match('/^(\d{2}):(\d{2}):(\d{2})$/', $trimmed)) {
            return $trimmed;
        }

        return null;
    }
}
