<?php

namespace App\Services;

use App\Models\Device;
use App\Models\FleetSetting;
use App\Models\FleetSettingUnit;
use App\Models\GpsHourlyStat;
use App\Models\GpsHourlySpeedBucket;
use App\Models\GpsTrackRaw;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class FleetSpeedPerformanceService
{
    public const DEFAULT_GOOD_MIN = 22.0;
    public const DEFAULT_WARN_MIN = 18.0;
    public const DEFAULT_MIN_AVG_SPEED = 5.0;
    private const CACHE_VERSION_KEY = 'fleet_perf_cache_version';

    public function getThresholds(): array
    {
        $goodMin = SystemSetting::get('fleet_speed_good_min', self::DEFAULT_GOOD_MIN);
        $warnMin = SystemSetting::get('fleet_speed_warn_min', self::DEFAULT_WARN_MIN);

        $good = is_numeric($goodMin) ? (float) $goodMin : self::DEFAULT_GOOD_MIN;
        $warn = is_numeric($warnMin) ? (float) $warnMin : self::DEFAULT_WARN_MIN;

        if ($warn > $good) {
            $warn = $good;
        }

        return [
            'good_min' => round($good, 1),
            'warn_min' => round($warn, 1),
        ];
    }

    public function saveThresholds(float $goodMin, float $warnMin): array
    {
        if ($warnMin > $goodMin) {
            $warnMin = $goodMin;
        }

        SystemSetting::updateOrCreate(
            ['key' => 'fleet_speed_good_min'],
            [
                'value' => (string) round($goodMin, 1),
                'type' => 'string',
                'description' => 'Batas minimum kecepatan (km/h) indikator Biru (Bagus) Fleet Speed Performance',
            ]
        );
        SystemSetting::updateOrCreate(
            ['key' => 'fleet_speed_warn_min'],
            [
                'value' => (string) round($warnMin, 1),
                'type' => 'string',
                'description' => 'Batas minimum kecepatan (km/h) indikator Kuning (Kurang) Fleet Speed Performance',
            ]
        );

        Cache::forget('system_setting_fleet_speed_good_min');
        Cache::forget('system_setting_fleet_speed_warn_min');
        $this->invalidateCache();

        return $this->getThresholds();
    }

    public function invalidateCache(): void
    {
        $nextVersion = ((int) Cache::get(self::CACHE_VERSION_KEY, 1)) + 1;
        Cache::forever(self::CACHE_VERSION_KEY, $nextVersion);

        $ftNextVersion = ((int) Cache::get(FleetTrackingService::CACHE_VERSION_KEY, 1)) + 1;
        Cache::forever(FleetTrackingService::CACHE_VERSION_KEY, $ftNextVersion);
    }

    /**
     * Ambil daftar master devices sekali (cached 5 menit) lengkap dengan klasifikasi grup.
     */
    public function getDeviceIndex(): array
    {
        return Cache::remember('fleet_devices_match_index_v2', 300, function () {
            $devices = Device::orderBy('device_name')
                ->get(['device_id', 'device_name', 'unit_code', 'group_name', 'location', 'lokasi', 'series', 'status']);

            $byDeviceId = [];
            $records = [];

            foreach ($devices as $device) {
                $id = (string) $device->device_id;
                $trimmedId = ltrim($id, '0');
                $nameUpper = strtoupper(trim((string) ($device->device_name ?? '')));
                $unitUpper = strtoupper(trim((string) ($device->unit_code ?? '')));

                $entry = [
                    'device_id'   => $id,
                    'trimmed_id'  => $trimmedId,
                    'device_name' => $device->device_name,
                    'unit_code'   => $device->unit_code,
                    'group_name'  => $device->group_name,
                    'group_label' => $this->resolveGroupLabel($nameUpper, $device->group_name, $device->series),
                    'location'    => strtoupper(trim((string) ($device->lokasi ?: ($device->location ?? '')))),
                    'series'      => $device->series,
                    'status'      => $device->status,
                    'name_upper'  => $nameUpper,
                    'unit_upper'  => $unitUpper,
                    'name_alnum'  => preg_replace('/[^A-Z0-9]/', '', $nameUpper),
                    'unit_alnum'  => preg_replace('/[^A-Z0-9]/', '', $unitUpper),
                    'name_tokens' => array_values(array_filter(preg_split('/[-_\s]+/', $nameUpper) ?: [])),
                    'unit_tokens' => array_values(array_filter(preg_split('/[-_\s]+/', $unitUpper) ?: [])),
                ];

                $byDeviceId[$id] = $entry;
                if ($trimmedId !== '' && !isset($byDeviceId[$trimmedId])) {
                    $byDeviceId[$trimmedId] = $entry;
                }
                $records[] = $entry;
            }

            return [
                'by_id' => $byDeviceId,
                'list'  => $records,
            ];
        });
    }

    /**
     * Katalog unit lengkap untuk dropdown & grid picker pada modal Input PC / Settingan Fleet.
     */
    public function getPickerCatalog(array $defaultLocations = [], array $defaultSeries = []): array
    {
        $deviceList = collect($this->getDeviceIndex()['list'] ?? []);

        $devices = $deviceList->map(fn ($d) => [
            'device_id'   => $d['device_id'],
            'device_name' => $d['device_name'],
            'unit_code'   => $d['unit_code'],
            'group_label' => $d['group_label'],
            'location'    => $d['location'],
            'series'      => $d['series'],
            'status'      => $d['status'],
        ])->values()->all();

        $groups = $deviceList
            ->pluck('group_label')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $locations = collect($defaultLocations)
            ->merge($deviceList->pluck('location'))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $series = collect($defaultSeries)
            ->merge($deviceList->pluck('series'))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique(fn ($v) => strtoupper($v))
            ->values()
            ->all();

        return [
            'devices'   => $devices,
            'groups'    => $groups,
            'locations' => $locations,
            'series'    => $series,
        ];
    }

    private function resolveGroupLabel(string $deviceNameUpper, ?string $groupName = null, ?string $series = null): string
    {
        $parts = explode('-', $deviceNameUpper);
        if (count($parts) >= 2) {
            $type = $parts[1];
            if ($type === 'B' || $type === 'BUS') return 'BUS - GPE';
            if ($type === 'DT') return 'DT - GPE';
            if ($type === 'FT' || $type === 'GFTH') return 'FT - GPE';
            if ($type === 'HD') return 'HD - GPE';
            if ($type === 'LV') return 'PATROL - GPE';
            if ($type === 'WT') return 'WT - GPE';
        }

        $metaText = strtoupper(trim((string) $groupName . ' ' . (string) $series));
        if ($metaText !== '') {
            if (preg_match('/\b(HD|OHT)\b/', $metaText)) return 'HD - GPE';
            if (preg_match('/\bDT\b/', $metaText)) return 'DT - GPE';
            if (preg_match('/\bFT\b|\bGFTH\b/', $metaText)) return 'FT - GPE';
            if (preg_match('/\bWT\b/', $metaText)) return 'WT - GPE';
            if (preg_match('/\b(BUS|B)\b/', $metaText)) return 'BUS - GPE';
            if (preg_match('/\bLV\b|PATROL/', $metaText)) return 'PATROL - GPE';
        }

        return 'OTHER - GPE';
    }

    /**
     * Cocokkan kode unit (misal "826", "7815", "1227", "GPE-HD-705") ke tabel devices secara aman.
     */
    public function matchDevice(string $hdCode, ?array $deviceIndex = null): ?array
    {
        $raw = strtoupper(trim($hdCode));
        if ($raw === '') {
            return null;
        }

        $index = $deviceIndex ?? $this->getDeviceIndex();
        $alnum = preg_replace('/[^A-Z0-9]/', '', $raw);
        $trimmedRaw = ltrim($raw, '0');

        if (isset($index['by_id'][$raw])) {
            return $index['by_id'][$raw];
        }
        if ($trimmedRaw !== '' && isset($index['by_id'][$trimmedRaw])) {
            return $index['by_id'][$trimmedRaw];
        }

        $inputTokens = array_values(array_filter(preg_split('/[-_\s]+/', $raw) ?: []));
        $inputLast = end($inputTokens) ?: $raw;
        $isPureNumericInput = ctype_digit($inputLast);
        $inputLastNoZero = $isPureNumericInput ? ltrim($inputLast, '0') : $inputLast;

        $bestMatch = null;
        $bestScore = -1;

        foreach ($index['list'] as $dev) {
            $score = 0;

            if ($dev['unit_alnum'] !== '' && $dev['unit_alnum'] === $alnum) {
                $score = 100;
            } elseif ($dev['name_alnum'] !== '' && $dev['name_alnum'] === $alnum) {
                $score = 95;
            } elseif (count($inputTokens) >= 2 && $dev['name_alnum'] !== '' && str_ends_with($dev['name_alnum'], $alnum)) {
                $score = 88;
            } elseif ($this->tokensMatchExact($dev['unit_tokens'], $inputLast, $inputLastNoZero, $isPureNumericInput)) {
                $score = 82;
            } elseif ($this->tokensMatchExact($dev['name_tokens'], $inputLast, $inputLastNoZero, $isPureNumericInput)) {
                $score = 75;
            }

            if ($score <= 0) {
                continue;
            }

            if (count($inputTokens) === 1 && $isPureNumericInput) {
                if (in_array($dev['group_label'], ['HD - GPE', 'DT - GPE'], true) || str_contains($dev['unit_upper'], 'OHT')) {
                    $score += 5;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $dev;
            }
        }

        return $bestMatch;
    }

    private function tokensMatchExact(array $tokens, string $target, string $targetNoZero, bool $isNumeric): bool
    {
        if (empty($tokens)) {
            return false;
        }

        $lastToken = end($tokens);
        if ($lastToken === $target) {
            return true;
        }
        if ($isNumeric && ctype_digit($lastToken) && ltrim($lastToken, '0') === $targetNoZero) {
            return true;
        }

        foreach ($tokens as $tok) {
            if ($tok === $target) {
                return true;
            }
        }

        return false;
    }

    public function parseHdCodes(string|array|null $input): array
    {
        if (is_array($input)) {
            $rawItems = $input;
        } else {
            $rawItems = preg_split('/[,;\r\n\t]+/', (string) $input) ?: [];
        }

        $codes = [];
        foreach ($rawItems as $item) {
            $trimmed = trim((string) $item);
            $upper = strtoupper($trimmed);
            if ($upper === '' || in_array($upper, ['-', '--', '---', 'N/A', 'NA', 'NONE', 'NULL', 'KOSONG'], true)) {
                continue;
            }

            $spaceParts = preg_split('/\s+/', $trimmed) ?: [];
            if (count($spaceParts) > 1 && collect($spaceParts)->every(fn ($p) => ctype_digit($p))) {
                foreach ($spaceParts as $num) {
                    $codes[] = strtoupper($num);
                }
            } else {
                $codes[] = strtoupper($trimmed);
            }
        }

        return array_values(array_unique($codes));
    }

    public function resolveShiftWindows(string $date, string $shift): array
    {
        $baseDate = Carbon::parse($date)->format('Y-m-d');
        $nextDate = Carbon::parse($baseDate)->addDay()->format('Y-m-d');

        $slots = [];
        switch ($shift) {
            case 'shift1':
                foreach (range(7, 18) as $h) {
                    $slots[] = ['date' => $baseDate, 'hour' => $h];
                }
                $shiftLabel = 'SHIFT 1 (07:00 - 19:00)';
                break;
            case 'shift2':
                foreach (range(19, 23) as $h) {
                    $slots[] = ['date' => $baseDate, 'hour' => $h];
                }
                foreach (range(0, 6) as $h) {
                    $slots[] = ['date' => $nextDate, 'hour' => $h];
                }
                $shiftLabel = 'SHIFT 2 (19:00 - 07:00)';
                break;
            case 'op_pagi':
                foreach (range(7, 11) as $h) {
                    $slots[] = ['date' => $baseDate, 'hour' => $h];
                }
                $shiftLabel = 'OP. PAGI (07:00 - 12:00)';
                break;
            case 'op_siang':
                foreach (range(12, 18) as $h) {
                    $slots[] = ['date' => $baseDate, 'hour' => $h];
                }
                $shiftLabel = 'OP. SIANG (12:00 - 19:00)';
                break;
            case 'op_malam':
                foreach (range(19, 23) as $h) {
                    $slots[] = ['date' => $baseDate, 'hour' => $h];
                }
                $shiftLabel = 'OP. MALAM (19:00 - 00:00)';
                break;
            case 'op_dini_hari':
                foreach (range(0, 6) as $h) {
                    $slots[] = ['date' => $baseDate, 'hour' => $h];
                }
                $shiftLabel = 'OP. DINI HARI (00:00 - 07:00)';
                break;
            default:
                foreach (range(0, 23) as $h) {
                    $slots[] = ['date' => $baseDate, 'hour' => $h];
                }
                $shiftLabel = 'FULL DAY (00:00 - 23:59)';
                break;
        }

        $w3Slots = array_slice($slots, 0, 3);
        $w5Slots = array_slice($slots, 0, 5);
        $now = Carbon::now();

        return [
            'date'           => $baseDate,
            'next_date'      => $nextDate,
            'shift'          => $shift,
            'shift_label'    => $shiftLabel,
            'slots'          => $slots,
            'w3_slots'       => $w3Slots,
            'w5_slots'       => $w5Slots,
            'w3_label'       => $this->formatWindowLabel($w3Slots),
            'w5_label'       => $this->formatWindowLabel($w5Slots),
            'w3_progress'    => $this->computeWindowProgress($w3Slots, $now),
            'w5_progress'    => $this->computeWindowProgress($w5Slots, $now),
            'shift_progress' => $this->computeWindowProgress($slots, $now),
        ];
    }

    private function formatWindowLabel(array $slots): string
    {
        if (empty($slots)) {
            return '-';
        }
        $first = $slots[0];
        $last = end($slots);
        $startStr = str_pad((string) $first['hour'], 2, '0', STR_PAD_LEFT) . ':00';
        $endHour = ($last['hour'] + 1) % 24;
        $endStr = str_pad((string) $endHour, 2, '0', STR_PAD_LEFT) . ':00';

        return "{$startStr} - {$endStr}";
    }

    private function computeWindowProgress(array $slots, Carbon $now): string
    {
        if (empty($slots)) {
            return 'completed';
        }
        $first = $slots[0];
        $last = end($slots);
        $startAt = Carbon::parse($first['date'])->setHour($first['hour'])->setMinute(0)->setSecond(0);
        $endAt = Carbon::parse($last['date'])->setHour($last['hour'])->setMinute(59)->setSecond(59);

        if ($now->lt($startAt)) {
            return 'upcoming';
        }
        if ($now->lte($endAt)) {
            return 'running';
        }
        return 'completed';
    }

    public function getFleetPerformance(string $date, string $shift, array $filters = []): array
    {
        $windows = $this->resolveShiftWindows($date, $shift);
        $thresholds = $this->getThresholds();
        $rawMin = $filters['min_speed'] ?? self::DEFAULT_MIN_AVG_SPEED;
        $minSpeed = is_numeric($rawMin) ? round(max(0.0, min(100.0, (float) $rawMin)), 1) : self::DEFAULT_MIN_AVG_SPEED;
        $mccArea = !empty($filters['mcc_area']) ? FleetSetting::normalizeMccArea((string) $filters['mcc_area']) : null;

        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        $cacheTtl = ($windows['shift_progress'] === 'running') ? 60 : 120;
        $minKey = str_replace('.', '_', number_format($minSpeed, 1, '.', ''));
        $areaKey = $mccArea ? preg_replace('/[^A-Z0-9_]/', '_', $mccArea) : 'ALL';
        $cacheKey = "fleet_perf_v5_{$version}_{$windows['date']}_{$shift}_min{$minKey}_area{$areaKey}";

        $basePayload = Cache::remember($cacheKey, $cacheTtl, function () use ($windows, $thresholds, $minSpeed, $mccArea) {
            return $this->buildFleetPerformance($windows, $thresholds, $minSpeed, $mccArea);
        });

        $rows = collect($basePayload['rows']);

        if (!empty($filters['status'])) {
            $statusFilter = strtoupper(trim((string) $filters['status']));
            $rows = $rows->filter(fn ($r) => strtoupper($r['status']) === $statusFilter);
        }

        if (!empty($filters['posisi'])) {
            $posisiFilter = strtoupper(trim((string) $filters['posisi']));
            $rows = $rows->filter(fn ($r) => strtoupper(trim((string) ($r['posisi'] ?? ''))) === $posisiFilter);
        }

        // Filter Location dari sidebar: cocokkan lokasi unit anggota di DB ATAU posisi PC
        if (!empty($filters['location'])) {
            $locFilter = strtoupper(trim((string) $filters['location']));
            $rows = $rows->filter(function ($r) use ($locFilter) {
                $posUpper = strtoupper(trim((string) ($r['posisi'] ?? '')));
                if ($posUpper === $locFilter || str_contains($posUpper, $locFilter)) {
                    return true;
                }
                foreach ($r['hd_details'] ?? [] as $hd) {
                    $uLoc = strtoupper(trim((string) ($hd['unit_location'] ?? '')));
                    if ($uLoc !== '' && str_contains($uLoc, $locFilter)) {
                        return true;
                    }
                }
                return false;
            });
        }

        if (!empty($filters['series'])) {
            $seriesFilter = strtoupper(trim((string) $filters['series']));
            $rows = $rows->filter(function ($r) use ($seriesFilter) {
                foreach ($r['hd_details'] ?? [] as $hd) {
                    $devSeries = strtoupper((string) ($hd['unit_series'] ?? ''));
                    if ($seriesFilter === 'VOLVO' || $seriesFilter === 'DT VOLVO') {
                        if (str_contains($devSeries, 'FMX') || str_contains($devSeries, 'VOLVO')) {
                            return true;
                        }
                    } elseif ($devSeries !== '' && str_contains($devSeries, $seriesFilter)) {
                        return true;
                    }
                }
                return false;
            });
        }

        if (!empty($filters['device_ids']) && is_array($filters['device_ids'])) {
            $allowedIds = array_flip(array_map(fn ($id) => ltrim((string) $id, '0'), $filters['device_ids']));
            $rows = $rows->filter(function ($r) use ($allowedIds) {
                foreach ($r['hd_details'] ?? [] as $hd) {
                    $cleanId = ltrim((string) ($hd['device_id'] ?? ''), '0');
                    if ($cleanId !== '' && isset($allowedIds[$cleanId])) {
                        return true;
                    }
                }
                return false;
            });
        }

        if (!empty($filters['color'])) {
            $colorFilter = strtolower(trim((string) $filters['color']));
            $windowTarget = match ($filters['color_window'] ?? 'shift') {
                '3h' => 'status_3h',
                '5h' => 'status_5h',
                default => 'status_shift',
            };
            $rows = $rows->filter(fn ($r) => ($r[$windowTarget]['level'] ?? '') === $colorFilter);
        }

        if (!empty($filters['search'])) {
            $q = strtolower(trim((string) $filters['search']));
            $rows = $rows->filter(function ($r) use ($q) {
                if (str_contains(strtolower($r['pc_code']), $q)) return true;
                if (str_contains(strtolower((string) ($r['posisi'] ?? '')), $q)) return true;
                if (str_contains(strtolower($r['hd_list_label']), $q)) return true;
                foreach ($r['hd_details'] ?? [] as $hd) {
                    if (str_contains(strtolower((string) ($hd['device_name'] ?? '')), $q)) {
                        return true;
                    }
                }
                return false;
            });
        }

        $filteredRows = $rows->values()->all();

        $summary = [
            'total_pc'     => count($filteredRows),
            'total_units'  => 0,
            'active_units' => 0,
            'rfu_count'    => 0,
            'bd_count'     => 0,
            'blue_3h'      => 0,
            'yellow_3h'    => 0,
            'red_3h'       => 0,
            'blue_5h'      => 0,
            'yellow_5h'    => 0,
            'red_5h'       => 0,
            'nodata_5h'    => 0,
            'blue_shift'   => 0,
            'yellow_shift' => 0,
            'red_shift'    => 0,
            'nodata_shift' => 0,
        ];

        foreach ($filteredRows as $r) {
            $summary['total_units'] += (int) ($r['total_hd'] ?? 0);
            $summary['active_units'] += (int) ($r['active_hd'] ?? 0);

            if (strtoupper($r['status']) === 'BD') {
                $summary['bd_count']++;
            } else {
                $summary['rfu_count']++;
            }

            match ($r['status_3h']['level'] ?? '') {
                'good'  => $summary['blue_3h']++,
                'warn'  => $summary['yellow_3h']++,
                'under' => $summary['red_3h']++,
                default => null,
            };

            match ($r['status_5h']['level'] ?? '') {
                'good'   => $summary['blue_5h']++,
                'warn'   => $summary['yellow_5h']++,
                'under'  => $summary['red_5h']++,
                'nodata' => $summary['nodata_5h']++,
                default  => null,
            };

            match ($r['status_shift']['level'] ?? '') {
                'good'   => $summary['blue_shift']++,
                'warn'   => $summary['yellow_shift']++,
                'under'  => $summary['red_shift']++,
                'nodata' => $summary['nodata_shift']++,
                default  => null,
            };
        }

        $nowWita = Carbon::now();
        $nextHour = ($nowWita->hour + 1) % 24;
        $meta = $basePayload['meta'];
        $meta['updated_at_wita'] = $nowWita->format('d M Y H:i') . ' WITA';
        $meta['current_hour_label'] = str_pad((string) $nowWita->hour, 2, '0', STR_PAD_LEFT)
            . ':00 - ' . str_pad((string) $nextHour, 2, '0', STR_PAD_LEFT) . ':00 WITA';

        return [
            'rows'       => $filteredRows,
            'summary'    => $summary,
            'meta'       => $meta,
            'thresholds' => $thresholds,
            'positions'  => $basePayload['positions'],
        ];
    }

    public function getParentShiftCandidates(string $date, string $shift): array
    {
        $baseDate = Carbon::parse($date)->format('Y-m-d');
        $prevDate = Carbon::parse($baseDate)->subDay()->format('Y-m-d');

        // Sub-filter jam operasional mewarisi Settingan Fleet shift induknya:
        // - Pagi (07:00-12:00) & Siang (12:00-19:00) -> Shift 1 tanggal tersebut
        // - Malam (19:00-00:00) -> Shift 2 tanggal tersebut
        // - Dini Hari (00:00-07:00) -> Shift 2 hari sebelumnya (lalu Shift 2 tanggal sama)
        return match ($shift) {
            'op_pagi', 'op_siang' => [
                ['date' => $baseDate, 'shift' => 'shift1'],
            ],
            'op_malam' => [
                ['date' => $baseDate, 'shift' => 'shift2'],
            ],
            'op_dini_hari' => [
                ['date' => $prevDate, 'shift' => 'shift2'],
                ['date' => $baseDate, 'shift' => 'shift2'],
            ],
            'full' => [
                ['date' => $baseDate, 'shift' => 'shift1'],
                ['date' => $baseDate, 'shift' => 'shift2'],
            ],
            default => [],
        };
    }

    public function resolveManagedShiftTarget(string $date, string $shift, ?string $mccArea = null): array
    {
        $baseDate = Carbon::parse($date)->format('Y-m-d');
        $normalizedShift = trim((string) $shift);
        $normArea = FleetSetting::normalizeMccArea($mccArea);

        if (in_array($normalizedShift, ['shift1', 'shift2'], true)) {
            return ['date' => $baseDate, 'shift' => $normalizedShift];
        }

        $candidates = $this->getParentShiftCandidates($baseDate, $normalizedShift);
        if (empty($candidates)) {
            return ['date' => $baseDate, 'shift' => 'shift1'];
        }

        foreach ($candidates as $cand) {
            $q = FleetSetting::where('fleet_date', $cand['date'])->where('shift', $cand['shift']);
            if ($normArea !== null) {
                $q->where('mcc_area', $normArea);
            }
            if ($q->exists()) {
                return $cand;
            }
        }

        $directQ = FleetSetting::where('fleet_date', $baseDate)->where('shift', $normalizedShift);
        if ($normArea !== null) {
            $directQ->where('mcc_area', $normArea);
        }
        if ($directQ->exists()) {
            return ['date' => $baseDate, 'shift' => $normalizedShift];
        }

        return $candidates[0];
    }

    private function resolveFleetsForWindows(array $windows, ?string $mccArea = null): array
    {
        $date = $windows['date'];
        $shift = $windows['shift'];
        $normArea = FleetSetting::normalizeMccArea($mccArea);

        $query = FleetSetting::with('units')
            ->where('fleet_date', $date)
            ->where('shift', $shift);
        if ($normArea !== null) {
            $query->where('mcc_area', $normArea);
        }
        $fleets = $query->orderBy('pc_code')->get();

        if ($fleets->isNotEmpty()) {
            return [
                'fleets'       => $fleets,
                'source_date'  => $date,
                'source_shift' => $shift,
                'inherited'    => false,
            ];
        }

        $candidates = $this->getParentShiftCandidates($date, $shift);

        foreach ($candidates as $cand) {
            $fbQuery = FleetSetting::with('units')
                ->where('fleet_date', $cand['date'])
                ->where('shift', $cand['shift']);
            if ($normArea !== null) {
                $fbQuery->where('mcc_area', $normArea);
            }
            $fallback = $fbQuery->orderBy('pc_code')->get();

            if ($fallback->isNotEmpty()) {
                return [
                    'fleets'       => $fallback,
                    'source_date'  => $cand['date'],
                    'source_shift' => $cand['shift'],
                    'inherited'    => true,
                ];
            }
        }

        return [
            'fleets'       => $fleets,
            'source_date'  => $date,
            'source_shift' => $shift,
            'inherited'    => false,
        ];
    }

    private function buildFleetPerformance(array $windows, array $thresholds, float $minSpeed = self::DEFAULT_MIN_AVG_SPEED, ?string $mccArea = null): array
    {
        $resolvedFleets = $this->resolveFleetsForWindows($windows, $mccArea);
        $fleets = $resolvedFleets['fleets']->sortBy(function (FleetSetting $f) {
            return sprintf('%02d|%s', FleetSetting::mccAreaOrder($f->mcc_area), strtoupper($f->pc_code));
        })->values();

        $positions = $fleets->pluck('posisi')->filter()->unique()->values()->all();

        $meta = [
            'date'              => $windows['date'],
            'shift'             => $windows['shift'],
            'shift_label'       => $windows['shift_label'],
            'w3_label'          => $windows['w3_label'],
            'w5_label'          => $windows['w5_label'],
            'w3_progress'       => $windows['w3_progress'],
            'w5_progress'       => $windows['w5_progress'],
            'shift_progress'    => $windows['shift_progress'],
            'min_speed'         => $minSpeed,
            'mcc_area'          => $mccArea,
            'has_settings'      => $fleets->isNotEmpty(),
            'setting_inherited' => $resolvedFleets['inherited'],
            'setting_source'    => $resolvedFleets['inherited']
                ? strtoupper($resolvedFleets['source_shift']) . ' (' . $resolvedFleets['source_date'] . ')'
                : null,
        ];

        if ($fleets->isEmpty()) {
            return [
                'rows'      => [],
                'meta'      => $meta,
                'positions' => [],
            ];
        }

        $deviceIndex = $this->getDeviceIndex();
        $allDeviceIds = [];
        $resolvedUnitMap = [];

        foreach ($fleets as $fleet) {
            foreach ($fleet->units as $unit) {
                $matched = null;
                if (!empty($unit->device_id) && isset($deviceIndex['by_id'][(string) $unit->device_id])) {
                    $matched = $deviceIndex['by_id'][(string) $unit->device_id];
                } else {
                    $matched = $this->matchDevice($unit->hd_code, $deviceIndex);
                    if ($matched && $unit->device_id !== $matched['device_id']) {
                        FleetSettingUnit::where('id', $unit->id)->update(['device_id' => $matched['device_id']]);
                    }
                }

                $resolvedUnitMap[$unit->id] = $matched;
                if ($matched) {
                    $allDeviceIds[$matched['device_id']] = $matched['device_id'];
                    if (!empty($matched['trimmed_id'])) {
                        $allDeviceIds[$matched['trimmed_id']] = $matched['trimmed_id'];
                    }
                }
            }
        }

        $statsByDeviceSlot = [];
        $bucketFallback = false;
        if (!empty($allDeviceIds)) {
            $statsByDeviceSlot = $this->fetchHourlyStatsBatch(array_values($allDeviceIds), $windows, $minSpeed, $bucketFallback);
        }
        $meta['bucket_fallback'] = $bucketFallback;

        $w3Keys = $this->slotKeySet($windows['w3_slots']);
        $w5Keys = $this->slotKeySet($windows['w5_slots']);
        $shiftKeys = $this->slotKeySet($windows['slots']);

        $resultRows = [];
        foreach ($fleets as $fleet) {
            $pcGoodMin = $fleet->target_good ?? $thresholds['good_min'];
            $pcWarnMin = $fleet->target_warn ?? $thresholds['warn_min'];
            $fleetStatus = strtoupper(trim((string) ($fleet->status ?: 'RFU')));

            $agg3 = ['sum' => 0.0, 'count' => 0, 'max' => 0.0];
            $agg5 = ['sum' => 0.0, 'count' => 0, 'max' => 0.0];
            $aggShift = ['sum' => 0.0, 'count' => 0, 'max' => 0.0];

            $hdDetails = [];
            $matchedHdCount = 0;
            $activeHdCount = 0;

            foreach ($fleet->units as $unit) {
                $matched = $resolvedUnitMap[$unit->id] ?? null;
                $hd3 = ['sum' => 0.0, 'count' => 0, 'max' => 0.0];
                $hd5 = ['sum' => 0.0, 'count' => 0, 'max' => 0.0];
                $hdShift = ['sum' => 0.0, 'count' => 0, 'max' => 0.0];

                if ($matched) {
                    $matchedHdCount++;
                    $lookupIds = array_unique(array_filter([$matched['device_id'], $matched['trimmed_id'] ?? null]));

                    foreach ($shiftKeys as $slotKey => $_) {
                        $stat = null;
                        foreach ($lookupIds as $lid) {
                            if (isset($statsByDeviceSlot[$lid][$slotKey])) {
                                $stat = $statsByDeviceSlot[$lid][$slotKey];
                                break;
                            }
                        }

                        if (!$stat || $stat['count'] <= 0) {
                            continue;
                        }

                        $hdShift['sum'] += $stat['sum'];
                        $hdShift['count'] += $stat['count'];
                        $hdShift['max'] = max($hdShift['max'], $stat['max']);

                        if (isset($w3Keys[$slotKey])) {
                            $hd3['sum'] += $stat['sum'];
                            $hd3['count'] += $stat['count'];
                            $hd3['max'] = max($hd3['max'], $stat['max']);
                        }
                        if (isset($w5Keys[$slotKey])) {
                            $hd5['sum'] += $stat['sum'];
                            $hd5['count'] += $stat['count'];
                            $hd5['max'] = max($hd5['max'], $stat['max']);
                        }
                    }
                }

                if ($hdShift['count'] > 0) {
                    $activeHdCount++;
                }

                $agg3['sum'] += $hd3['sum'];
                $agg3['count'] += $hd3['count'];
                $agg3['max'] = max($agg3['max'], $hd3['max']);

                $agg5['sum'] += $hd5['sum'];
                $agg5['count'] += $hd5['count'];
                $agg5['max'] = max($agg5['max'], $hd5['max']);

                $aggShift['sum'] += $hdShift['sum'];
                $aggShift['count'] += $hdShift['count'];
                $aggShift['max'] = max($aggShift['max'], $hdShift['max']);

                $hdAvg3 = $hd3['count'] > 0 ? round($hd3['sum'] / $hd3['count'], 1) : null;
                $hdAvg5 = $hd5['count'] > 0 ? round($hd5['sum'] / $hd5['count'], 1) : null;
                $hdAvgShift = $hdShift['count'] > 0 ? round($hdShift['sum'] / $hdShift['count'], 1) : null;

                $hdDetails[] = [
                    'hd_code'       => $unit->hd_code,
                    'matched'       => (bool) $matched,
                    'device_id'     => $matched['device_id'] ?? null,
                    'device_name'   => $matched['device_name'] ?? null,
                    'unit_location' => $matched['location'] ?? null,
                    'unit_series'   => $matched['series'] ?? null,
                    'unit_status'   => $matched['status'] ?? null,
                    'avg_3h'        => $hdAvg3,
                    'avg_5h'        => $hdAvg5,
                    'avg_shift'     => $hdAvgShift,
                    'max_speed'     => $hdShift['count'] > 0 ? round($hdShift['max'], 1) : null,
                    'records_shift' => $hdShift['count'],
                    'status_3h'     => $this->classifySpeed($hdAvg3, $fleetStatus, $pcGoodMin, $pcWarnMin, $hd3['count'] > 0),
                    'status_5h'     => $this->classifySpeed($hdAvg5, $fleetStatus, $pcGoodMin, $pcWarnMin, $hd5['count'] > 0),
                ];
            }

            $avg3h = $agg3['count'] > 0 ? round($agg3['sum'] / $agg3['count'], 1) : null;
            $avg5h = $agg5['count'] > 0 ? round($agg5['sum'] / $agg5['count'], 1) : null;
            $avgShift = $aggShift['count'] > 0 ? round($aggShift['sum'] / $aggShift['count'], 1) : null;
            $maxSpeed = $aggShift['count'] > 0 ? round($aggShift['max'], 1) : null;

            $rowMccArea = FleetSetting::normalizeMccArea($fleet->mcc_area) ?? 'UMUM';

            $resultRows[] = [
                'id'             => $fleet->id,
                'mcc_area'       => $rowMccArea,
                'mcc_area_label' => FleetSetting::mccAreaLabel($rowMccArea),
                'mcc_area_order' => FleetSetting::mccAreaOrder($rowMccArea),
                'pc_code'        => $fleet->pc_code,
                'posisi'        => $fleet->posisi ?: '-',
                'status'        => $fleetStatus,
                'notes'         => $fleet->notes,
                'target_good'   => $pcGoodMin,
                'target_warn'   => $pcWarnMin,
                'total_hd'      => $fleet->units->count(),
                'matched_hd'    => $matchedHdCount,
                'active_hd'     => $activeHdCount,
                'hd_list_label' => $fleet->units->pluck('hd_code')->implode(', '),
                'avg_3h'        => $avg3h,
                'avg_5h'        => $avg5h,
                'avg_shift'     => $avgShift,
                'max_speed'     => $maxSpeed,
                'records_3h'    => $agg3['count'],
                'records_5h'    => $agg5['count'],
                'records_shift' => $aggShift['count'],
                'status_3h'     => $this->classifySpeed($avg3h, $fleetStatus, $pcGoodMin, $pcWarnMin, $agg3['count'] > 0),
                'status_5h'     => $this->classifySpeed($avg5h, $fleetStatus, $pcGoodMin, $pcWarnMin, $agg5['count'] > 0),
                'status_shift'  => $this->classifySpeed($avgShift, $fleetStatus, $pcGoodMin, $pcWarnMin, $aggShift['count'] > 0),
                'w3_progress'   => $windows['w3_progress'],
                'w5_progress'   => $windows['w5_progress'],
                'hd_details'    => $hdDetails,
            ];
        }

        return [
            'rows'      => $resultRows,
            'meta'      => $meta,
            'positions' => $positions,
        ];
    }

    private function applyWindowScope($query, array $windows): void
    {
        if ($windows['shift'] === 'shift2') {
            $baseDate = $windows['date'];
            $nextDate = $windows['next_date'];
            $query->where(function ($q) use ($baseDate, $nextDate) {
                $q->where(function ($q1) use ($baseDate) {
                    $q1->where('record_date', $baseDate)->where('record_hour', '>=', 19);
                })->orWhere(function ($q2) use ($nextDate) {
                    $q2->where('record_date', $nextDate)->where('record_hour', '<=', 6);
                });
            });
        } else {
            $hours = array_map(fn ($s) => $s['hour'], $windows['slots']);
            $query->where('record_date', $windows['date'])
                ->whereIn('record_hour', $hours);
        }
    }

    private function hasBucketsTable(): bool
    {
        if (Cache::get('has_gps_hourly_speed_buckets_tbl') === true) {
            return true;
        }
        $exists = Schema::hasTable('gps_hourly_speed_buckets');
        if ($exists) {
            Cache::put('has_gps_hourly_speed_buckets_tbl', true, 3600);
        }
        return $exists;
    }

    private function fetchHourlyStatsBatch(array $deviceIds, array $windows, float $minSpeed = self::DEFAULT_MIN_AVG_SPEED, bool &$bucketFallback = false): array
    {
        $indexed = [];
        $bucketFallback = false;

        try {
            $useBuckets = ($minSpeed > 0) && $this->hasBucketsTable();

            if ($useBuckets) {
                $bucketScope = GpsHourlySpeedBucket::query();
                $this->applyWindowScope($bucketScope, $windows);
                $hasBucketData = $bucketScope->exists();

                if ($hasBucketData) {
                    $minBucket = min((int) floor($minSpeed), 15);
                    $bQuery = GpsHourlySpeedBucket::select(
                            'device_id',
                            'record_date',
                            'record_hour',
                            DB::raw('MAX(max_speed) as max_speed'),
                            DB::raw('SUM(sum_speed) as sum_speed'),
                            DB::raw('SUM(total_records) as total_records')
                        )
                        ->whereIn('device_id', $deviceIds)
                        ->where('speed_bucket', '>=', $minBucket)
                        ->where('total_records', '>', 0)
                        ->groupBy('device_id', 'record_date', 'record_hour');
                    $this->applyWindowScope($bQuery, $windows);

                    foreach ($bQuery->get() as $row) {
                        $dateStr = $row->record_date instanceof Carbon
                            ? $row->record_date->format('Y-m-d')
                            : substr((string) $row->record_date, 0, 10);
                        $slotKey = $dateStr . '|' . (int) $row->record_hour;
                        $devId = (string) $row->device_id;

                        $indexed[$devId][$slotKey] = [
                            'sum'   => (float) $row->sum_speed,
                            'count' => (int) $row->total_records,
                            'max'   => (float) $row->max_speed,
                        ];
                    }
                } else {
                    // Tanggal ini belum memiliki bucket rollup -> fallback cepat ke gps_hourly_stats
                    $useBuckets = false;
                    $statScope = GpsHourlyStat::query();
                    $this->applyWindowScope($statScope, $windows);
                    if ($statScope->exists()) {
                        $bucketFallback = true;
                    }
                }
            } elseif ($minSpeed > 0) {
                $bucketFallback = true;
            }

            if (!$useBuckets) {
                $query = GpsHourlyStat::select('device_id', 'record_date', 'record_hour', 'max_speed', 'sum_speed', 'total_records')
                    ->whereIn('device_id', $deviceIds)
                    ->where('total_records', '>', 0);
                $this->applyWindowScope($query, $windows);

                foreach ($query->get() as $row) {
                    $dateStr = $row->record_date instanceof Carbon
                        ? $row->record_date->format('Y-m-d')
                        : substr((string) $row->record_date, 0, 10);
                    $slotKey = $dateStr . '|' . (int) $row->record_hour;
                    $devId = (string) $row->device_id;

                    $indexed[$devId][$slotKey] = [
                        'sum'   => (float) $row->sum_speed,
                        'count' => (int) $row->total_records,
                        'max'   => (float) $row->max_speed,
                    ];
                }
            }

            $now = Carbon::now();
            $currentSlotKey = $now->format('Y-m-d') . '|' . (int) $now->hour;
            $shiftSlotKeys = $this->slotKeySet($windows['slots']);

            if (isset($shiftSlotKeys[$currentSlotKey])) {
                $curDate = $now->format('Y-m-d');
                $curHour = (int) $now->hour;
                $currentAlreadyRolledUp = Cache::get("gps_rollup_checked_{$curDate}_{$curHour}") === true;

                if (!$currentAlreadyRolledUp && $useBuckets) {
                    $currentAlreadyRolledUp = GpsHourlySpeedBucket::where('record_date', $curDate)
                        ->where('record_hour', $curHour)
                        ->exists();
                } elseif (!$currentAlreadyRolledUp) {
                    $currentAlreadyRolledUp = GpsHourlyStat::where('record_date', $curDate)
                        ->where('record_hour', $curHour)
                        ->exists();
                }

                // Skip scanning 9M+ gps_tracks_raw for offline/parked units if current hour rollup already ran
                if (!$currentAlreadyRolledUp) {
                    $missingDeviceIds = [];
                    foreach ($deviceIds as $did) {
                        $sDid = (string) $did;
                        if (!isset($indexed[$sDid][$currentSlotKey])) {
                            $missingDeviceIds[] = $sDid;
                        }
                    }

                    if (!empty($missingDeviceIds)) {
                        $hourStart = $now->copy()->startOfHour()->format('Y-m-d H:i:s');
                        $hourEnd = $now->format('Y-m-d H:i:s');

                        $rtQuery = GpsTrackRaw::from(DB::raw('gps_tracks_raw FORCE INDEX (gps_tracks_raw_gps_time_index)'))
                            ->select(
                                'device_id',
                                DB::raw('MAX(COALESCE(speed_decimal, speed)) as max_speed'),
                                DB::raw('SUM(COALESCE(speed_decimal, speed)) as sum_speed'),
                                DB::raw('COUNT(*) as total_records')
                            )
                            ->whereIn('device_id', $missingDeviceIds)
                            ->where('gps_time', '>=', $hourStart)
                            ->where('gps_time', '<=', $hourEnd)
                            ->groupBy('device_id');

                        if ($minSpeed > 0) {
                            $rtQuery->where('speed', '>=', $minSpeed);
                        } else {
                            $rtQuery->where('speed', '>', 0);
                        }

                        foreach ($rtQuery->get() as $rt) {
                            $devId = (string) $rt->device_id;
                            $indexed[$devId][$currentSlotKey] = [
                                'sum'   => (float) $rt->sum_speed,
                                'count' => (int) $rt->total_records,
                                'max'   => (float) $rt->max_speed,
                            ];
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('[FleetSpeedPerformanceService] Query stats fallback error: ' . $e->getMessage());
        }

        return $indexed;
    }

    private function slotKeySet(array $slots): array
    {
        $set = [];
        foreach ($slots as $s) {
            $set[$s['date'] . '|' . (int) $s['hour']] = true;
        }
        return $set;
    }

    public function classifySpeed(
        ?float $avgSpeed,
        string $fleetStatus,
        float $goodMin,
        float $warnMin,
        bool $hasData
    ): array {
        if (strtoupper(trim($fleetStatus)) === 'BD') {
            return [
                'level' => 'bd',
                'label' => 'BD',
                'badge' => 'badge-fleet-bd',
            ];
        }

        if (!$hasData || $avgSpeed === null) {
            return [
                'level' => 'nodata',
                'label' => 'No Data',
                'badge' => 'badge-fleet-nodata',
            ];
        }

        if ($avgSpeed >= $goodMin) {
            return [
                'level' => 'good',
                'label' => 'Bagus',
                'badge' => 'badge-fleet-blue',
            ];
        }

        if ($avgSpeed >= $warnMin) {
            return [
                'level' => 'warn',
                'label' => 'Kurang',
                'badge' => 'badge-fleet-yellow',
            ];
        }

        return [
            'level' => 'under',
            'label' => 'Under',
            'badge' => 'badge-fleet-red',
        ];
    }

    public function saveFleetSetting(array $data, ?int $userId = null): array
    {
        $date = Carbon::parse($data['fleet_date'])->format('Y-m-d');
        $shift = trim((string) ($data['shift'] ?? 'shift1'));
        $mccArea = FleetSetting::normalizeMccArea($data['mcc_area'] ?? 'UMUM') ?: 'UMUM';
        $pcCode = strtoupper(trim((string) $data['pc_code']));
        $posisi = isset($data['posisi']) ? strtoupper(trim((string) $data['posisi'])) : null;
        $status = strtoupper(trim((string) ($data['status'] ?? 'RFU')));
        if (!in_array($status, ['RFU', 'BD', 'STANDBY'], true)) {
            $status = str_contains($status, 'BD') ? 'BD' : 'RFU';
        }
        $hdCodes = $this->parseHdCodes($data['hd_codes'] ?? '');

        $deviceIndex = $this->getDeviceIndex();

        $result = DB::transaction(function () use ($data, $date, $shift, $mccArea, $pcCode, $posisi, $status, $hdCodes, $userId, $deviceIndex) {
            if (!empty($data['id'])) {
                $fleet = FleetSetting::findOrFail($data['id']);
                $fleet->update([
                    'fleet_date'  => $date,
                    'shift'       => $shift,
                    'mcc_area'    => !empty($data['mcc_area']) ? $mccArea : ($fleet->mcc_area ?: 'UMUM'),
                    'pc_code'     => $pcCode,
                    'posisi'      => $posisi,
                    'status'      => $status,
                    'target_good' => $data['target_good'] ?? null,
                    'target_warn' => $data['target_warn'] ?? null,
                    'notes'       => $data['notes'] ?? null,
                ]);
            } else {
                $fleet = FleetSetting::updateOrCreate(
                    [
                        'fleet_date' => $date,
                        'shift'      => $shift,
                        'mcc_area'   => $mccArea,
                        'pc_code'    => $pcCode,
                    ],
                    [
                        'posisi'      => $posisi,
                        'status'      => $status,
                        'target_good' => $data['target_good'] ?? null,
                        'target_warn' => $data['target_warn'] ?? null,
                        'notes'       => $data['notes'] ?? null,
                        'created_by'  => $userId,
                    ]
                );
            }

            $fleet->units()->delete();

            $matchedCount = 0;
            $unmatchedCodes = [];
            $now = now();
            $insertRows = [];

            foreach ($hdCodes as $code) {
                $matched = $this->matchDevice($code, $deviceIndex);
                if ($matched) {
                    $matchedCount++;
                } else {
                    $unmatchedCodes[] = $code;
                }
                $insertRows[] = [
                    'fleet_setting_id' => $fleet->id,
                    'hd_code'          => $code,
                    'device_id'        => $matched['device_id'] ?? null,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }

            if (!empty($insertRows)) {
                FleetSettingUnit::insert($insertRows);
            }

            return [
                'fleet'           => $fleet->load('units'),
                'total_units'     => count($hdCodes),
                'matched_units'   => $matchedCount,
                'unmatched_codes' => $unmatchedCodes,
            ];
        });

        $this->invalidateCache();

        return $result;
    }

    public function copyFromDateShift(
        string $sourceDate,
        string $sourceShift,
        string $targetDate,
        string $targetShift,
        ?int $userId = null,
        ?string $sourceArea = null,
        ?string $targetArea = null
    ): int {
        $srcDate = Carbon::parse($sourceDate)->format('Y-m-d');
        $dstDate = Carbon::parse($targetDate)->format('Y-m-d');
        $normSrcArea = FleetSetting::normalizeMccArea($sourceArea);
        $normDstArea = FleetSetting::normalizeMccArea($targetArea);

        $srcQuery = FleetSetting::with('units')
            ->where('fleet_date', $srcDate)
            ->where('shift', $sourceShift);
        if ($normSrcArea !== null) {
            $srcQuery->where('mcc_area', $normSrcArea);
        }
        $sources = $srcQuery->get();

        if ($sources->isEmpty()) {
            return 0;
        }

        $copied = 0;
        foreach ($sources as $src) {
            $this->saveFleetSetting([
                'fleet_date'  => $dstDate,
                'shift'       => $targetShift,
                'mcc_area'    => $normDstArea ?? ($src->mcc_area ?: 'UMUM'),
                'pc_code'     => $src->pc_code,
                'posisi'      => $src->posisi,
                'status'      => $src->status,
                'target_good' => $src->target_good,
                'target_warn' => $src->target_warn,
                'notes'       => $src->notes,
                'hd_codes'    => $src->units->pluck('hd_code')->toArray(),
            ], $userId);
            $copied++;
        }

        return $copied;
    }

    /**
     * Ekstrak daftar fleet dari grid Excel (2D array) baik format matriks vertikal
     * (EXCA/POSISI/STATUS/1..13 seperti 30_DMR_Selatan_SETTING FLEETxlsx.xlsx)
     * maupun format baris standar (PC | POSISI | STATUS | DAFTAR_HD).
     */
    public function parseMatrixRows(array $rows): array
    {
        // Normalisasi tiap baris menjadi array string trim
        $grid = [];
        foreach ($rows as $r) {
            if (!is_array($r)) continue;
            $grid[] = array_map(fn ($v) => trim((string) ($v ?? '')), array_values($r));
        }

        // Cari baris header "EXCA" vertikal (ditandai POSISI / STATUS berada tepat di bawahnya)
        $excaRowIndices = [];
        foreach ($grid as $rIdx => $row) {
            foreach ($row as $cIdx => $cell) {
                $upper = strtoupper($cell);
                if (in_array($upper, ['EXCA', 'EXCA/PC', 'EXCA / PC'], true)) {
                    $below1 = strtoupper($grid[$rIdx + 1][$cIdx] ?? '');
                    $below2 = strtoupper($grid[$rIdx + 2][$cIdx] ?? '');
                    if (in_array($below1, ['POSISI', 'STATUS'], true) || in_array($below2, ['POSISI', 'STATUS'], true)) {
                        $excaRowIndices[] = ['row' => $rIdx, 'labelCol' => $cIdx];
                        break;
                    }
                }
            }
        }

        if (!empty($excaRowIndices)) {
            return $this->extractVerticalMatrixBlocks($grid, $excaRowIndices);
        }

        // Fallback: format horizontal 1 PC per baris
        $parsed = [];
        foreach ($grid as $idx => $cols) {
            $nonEmpty = array_filter($cols, fn ($v) => $v !== '');
            if (empty($nonEmpty)) continue;

            $pc = strtoupper($cols[0] ?? '');
            if ($idx === 0 && in_array($pc, ['PC', 'EXCA', 'EXCA/PC', 'PC_CODE', 'UNIT PC'], true)) {
                continue;
            }
            if ($pc === '') continue;

            $posisi = strtoupper($cols[1] ?? '');
            $status = strtoupper($cols[2] ?? 'RFU');
            if (!in_array($status, ['RFU', 'BD', 'STANDBY'], true)) {
                $status = str_contains($status, 'BD') ? 'BD' : 'RFU';
            }
            $hdRaw = isset($cols[3]) ? implode(',', array_slice($cols, 3)) : '';
            $hdCodes = $this->parseHdCodes($hdRaw);
            if (empty($hdCodes)) {
                continue;
            }

            $parsed[] = [
                'pc_code'  => $pc,
                'posisi'   => $posisi,
                'status'   => $status,
                'hd_codes' => $hdCodes,
            ];
        }

        return $parsed;
    }

    private function extractVerticalMatrixBlocks(array $grid, array $excaHeaders): array
    {
        $totalRows = count($grid);
        $parsed = [];

        foreach ($excaHeaders as $bIdx => $headerInfo) {
            $startRow = $headerInfo['row'];
            $labelCol = $headerInfo['labelCol'];
            $endRow = isset($excaHeaders[$bIdx + 1]) ? ($excaHeaders[$bIdx + 1]['row'] - 1) : ($totalRows - 1);

            $excaRow = $grid[$startRow];
            $posisiRowIdx = null;
            $statusRowIdx = null;
            $firstUnitRowIdx = null;

            for ($r = $startRow + 1; $r <= min($startRow + 4, $endRow); $r++) {
                $lbl = strtoupper($grid[$r][$labelCol] ?? '');
                if ($lbl === 'POSISI') {
                    $posisiRowIdx = $r;
                } elseif ($lbl === 'STATUS') {
                    $statusRowIdx = $r;
                } elseif ($firstUnitRowIdx === null && ($lbl === '1' || $lbl === '01')) {
                    $firstUnitRowIdx = $r;
                }
            }

            if ($firstUnitRowIdx === null) {
                $firstUnitRowIdx = ($statusRowIdx ?? ($posisiRowIdx ?? $startRow)) + 1;
            }

            // Kumpulkan kolom EXCA yang valid; berhenti bila ada jeda >=2 kolom kosong atau tulisan OBSERVASI
            $pcColumns = [];
            $emptyGap = 0;
            $maxCols = count($excaRow);

            for ($c = $labelCol + 1; $c < $maxCols; $c++) {
                $pcName = strtoupper(trim($excaRow[$c] ?? ''));
                if ($pcName === '') {
                    $emptyGap++;
                    if ($emptyGap >= 2 && !empty($pcColumns)) {
                        break;
                    }
                    continue;
                }

                if (str_contains($pcName, 'OBSERVASI')) {
                    break;
                }

                $emptyGap = 0;
                $posisiVal = $posisiRowIdx !== null ? strtoupper(trim($grid[$posisiRowIdx][$c] ?? '')) : '';
                $statusVal = $statusRowIdx !== null ? strtoupper(trim($grid[$statusRowIdx][$c] ?? 'RFU')) : 'RFU';
                if (!in_array($statusVal, ['RFU', 'BD', 'STANDBY'], true)) {
                    $statusVal = str_contains($statusVal, 'BD') ? 'BD' : 'RFU';
                }

                $pcColumns[$c] = [
                    'pc_code'  => $pcName,
                    'posisi'   => $posisiVal,
                    'status'   => $statusVal,
                    'hd_codes' => [],
                ];
            }

            // Baca nomor unit ke bawah untuk tiap kolom EXCA dalam blok ini
            for ($r = $firstUnitRowIdx; $r <= $endRow; $r++) {
                $rowArr = $grid[$r] ?? [];
                foreach ($pcColumns as $c => &$pcItem) {
                    $cellVal = strtoupper(trim($rowArr[$c] ?? ''));
                    if ($cellVal !== '') {
                        $pcItem['hd_codes'][] = $cellVal;
                    }
                }
                unset($pcItem);
            }

            foreach ($pcColumns as $pcItem) {
                $pcItem['hd_codes'] = $this->parseHdCodes($pcItem['hd_codes']);
                if (empty($pcItem['hd_codes'])) {
                    continue;
                }
                $parsed[] = $pcItem;
            }
        }

        return $parsed;
    }

    public function importParsedItems(string $date, string $shift, array $items, ?int $userId = null, string $mccArea = 'UMUM'): array
    {
        $imported = 0;
        $skippedEmpty = 0;
        $unmatchedAll = [];
        $errors = [];
        $normArea = FleetSetting::normalizeMccArea($mccArea) ?: 'UMUM';

        foreach ($items as $idx => $item) {
            $pc = strtoupper(trim((string) ($item['pc_code'] ?? '')));
            if ($pc === '') continue;

            $hdCodes = $this->parseHdCodes($item['hd_codes'] ?? []);
            if (empty($hdCodes)) {
                $skippedEmpty++;
                continue;
            }

            try {
                $res = $this->saveFleetSetting([
                    'fleet_date' => $date,
                    'shift'      => $shift,
                    'mcc_area'   => $normArea,
                    'pc_code'    => $pc,
                    'posisi'     => $item['posisi'] ?? '',
                    'status'     => $item['status'] ?? 'RFU',
                    'hd_codes'   => $hdCodes,
                ], $userId);
                $imported++;
                foreach ($res['unmatched_codes'] as $u) {
                    $unmatchedAll[] = "{$pc}: {$u}";
                }
            } catch (\Throwable $e) {
                $errors[] = "Item " . ($idx + 1) . " ({$pc}): " . $e->getMessage();
            }
        }

        return [
            'imported'        => $imported,
            'skipped_empty'   => $skippedEmpty,
            'unmatched_codes' => array_values(array_unique($unmatchedAll)),
            'errors'          => $errors,
        ];
    }

    public function importFromTabularText(string $date, string $shift, string $rawText, ?int $userId = null): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($rawText)) ?: [];
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') continue;
            if (str_contains($line, "\t")) {
                $rows[] = explode("\t", $line);
            } elseif (str_contains($line, '|')) {
                $rows[] = explode('|', $line);
            } elseif (str_contains($line, ';')) {
                $rows[] = explode(';', $line);
            } else {
                $rows[] = explode(',', $line);
            }
        }

        $parsedItems = $this->parseMatrixRows($rows);
        return $this->importParsedItems($date, $shift, $parsedItems, $userId);
    }
}
