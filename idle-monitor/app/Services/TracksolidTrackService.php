<?php

namespace App\Services;

use App\Models\Device;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TracksolidTrackService
{
    private TracksolidApiService $apiService;

    public function __construct(TracksolidApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    /**
     * Tarik posisi LIVE terbaru seluruh unit Tracksolid dalam 1 request (jimi.user.device.location.list)
     * untuk menghemat kuota harian API Tracksolid.
     */
    public function syncAllLiveLocations(?string $targetAccount = null): array
    {
        $stats = [
            'total_fetched'  => 0,
            'total_inserted' => 0,
            'quota_limited'  => false,
            'errors'         => [],
        ];

        $account = trim((string) ($targetAccount ?: env('TRACKSOLID_USERNAME', '')));
        if ($account === '') {
            $stats['errors'][] = 'TRACKSOLID_USERNAME is not configured.';
            return $stats;
        }

        $response = $this->apiService->callApi('jimi.user.device.location.list', [
            'target' => $account,
        ]);

        if (!($response['success'] ?? false)) {
            $msg = (string) ($response['message'] ?? 'Tracksolid location.list failed');
            $stats['errors'][] = $msg;
            $stats['quota_limited'] = $this->isQuotaOrFrequencyError($msg, $response['code'] ?? null);
            return $stats;
        }

        $rawResult = $response['result'] ?? ($response['data'] ?? []);
        $items = (is_array($rawResult) && isset($rawResult['rows']) && is_array($rawResult['rows']))
            ? $rawResult['rows']
            : (is_array($rawResult) ? $rawResult : []);

        if (empty($items)) {
            return $stats;
        }

        $stats['total_fetched'] = count($items);
        $deviceMap = $this->loadDeviceMapByImei();
        $rows = [];
        $now = Carbon::now();

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $imei = trim((string) ($item['imei'] ?? ''));
            $gpsTimeRaw = trim((string) ($item['gpsTime'] ?? ''));
            if ($imei === '' || $gpsTimeRaw === '') {
                continue;
            }

            $lat = $item['lat'] ?? null;
            $lng = $item['lng'] ?? ($item['lon'] ?? null);
            if (!is_numeric($lat) || !is_numeric($lng) || (float) $lat == 0.0 || (float) $lng == 0.0) {
                continue;
            }

            try {
                $gpsTime = Carbon::parse($gpsTimeRaw, 'UTC')
                    ->setTimezone('Asia/Makassar')
                    ->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                continue;
            }

            $deviceInfo = $deviceMap[$imei] ?? null;
            $canonicalId = $deviceInfo['device_id'] ?? $imei;
            $deviceName = $deviceInfo['device_name'] ?? trim((string) ($item['deviceName'] ?? $imei));

            $speedRaw = $item['speed'] ?? ($item['gpsSpeed'] ?? 0);
            $speed = is_numeric($speedRaw) ? max(0.0, (float) $speedRaw) : 0.0;
            $accRaw = strtoupper(trim((string) ($item['accStatus'] ?? '')));
            $accState = in_array($accRaw, ['1', 'ON', 'TRUE'], true) ? 1 : 0;

            $dedupKey = $canonicalId . '|' . $gpsTime;
            $rows[$dedupKey] = [
                'device_id'     => $canonicalId,
                'device_name'   => $deviceName,
                'guid'          => 'ts_' . md5($canonicalId . '_' . $gpsTime),
                'latitude'      => (float) $lat,
                'longitude'     => (float) $lng,
                'speed'         => $speed,
                'speed_decimal' => $speed,
                'direction'     => (int) ($item['direction'] ?? $item['course'] ?? 0),
                'satellites'    => (int) ($item['satellite'] ?? $item['satellites'] ?? 0),
                'acc_state'     => $accState,
                'gps_time'      => $gpsTime,
                'report_time'   => $gpsTime,
                'source'        => 'tracksolid',
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        if (!empty($rows)) {
            $stats['total_inserted'] = $this->flushTrackRows(array_values($rows));
        }

        return $stats;
    }

    /**
     * Tarik histori track GPS per IMEI (jimi.device.track.list) — gunakan hanya untuk backfill/manual
     * karena memakan kuota per perangkat.
     */
    public function syncTracks(string $imei, string $beginTime, string $endTime): array
    {
        $stats = [
            'total_fetched'  => 0,
            'total_inserted' => 0,
            'quota_limited'  => false,
            'errors'         => [],
        ];

        Log::info("[Tracksolid Track Sync] Fetching tracks for IMEI: {$imei} from {$beginTime} to {$endTime}");

        $response = $this->apiService->callApi('jimi.device.track.list', [
            'imei'       => $imei,
            'begin_time' => $beginTime,
            'end_time'   => $endTime,
        ]);

        if (!($response['success'] ?? false)) {
            $msg = (string) ($response['message'] ?? 'Tracksolid track.list failed');
            $stats['errors'][] = $msg;
            $stats['quota_limited'] = $this->isQuotaOrFrequencyError($msg, $response['code'] ?? null);
            return $stats;
        }

        $tracks = $response['result'] ?? [];
        if (empty($tracks)) {
            return $stats;
        }

        $stats['total_fetched'] = count($tracks);
        $device = Device::where('imei', $imei)->orWhere('device_id', $imei)->first();
        $deviceName = $device ? $device->device_name : $imei;
        $canonicalDeviceId = ($device && !empty($device->device_id)) ? (string) $device->device_id : $imei;

        $insertData = [];
        $now = Carbon::now();

        foreach ($tracks as $track) {
            try {
                $gpsTimeRaw = $track['gpsTime'] ?? null;
                if (!$gpsTimeRaw) {
                    continue;
                }

                $gpsTime = Carbon::createFromFormat('Y-m-d H:i:s', $gpsTimeRaw, 'UTC')
                    ->setTimezone('Asia/Makassar')
                    ->format('Y-m-d H:i:s');

                $speed = isset($track['gpsSpeed']) ? max(0.0, (float) $track['gpsSpeed']) : 0.0;

                $insertData[$gpsTime] = [
                    'device_id'     => $canonicalDeviceId,
                    'device_name'   => $deviceName,
                    'guid'          => 'ts_' . md5($canonicalDeviceId . '_' . $gpsTime),
                    'latitude'      => $track['lat'] ?? null,
                    'longitude'     => $track['lng'] ?? null,
                    'speed'         => $speed,
                    'speed_decimal' => $speed,
                    'direction'     => isset($track['direction']) ? (int) $track['direction'] : 0,
                    'satellites'    => isset($track['satellite']) ? (int) $track['satellite'] : 0,
                    'acc_state'     => (isset($track['accStatus']) && $track['accStatus'] === 'ON') ? 1 : 0,
                    'gps_time'      => $gpsTime,
                    'report_time'   => $gpsTime,
                    'source'        => 'tracksolid',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];

                if (count($insertData) >= 500) {
                    $stats['total_inserted'] += $this->flushTrackRows(array_values($insertData));
                    $insertData = [];
                }
            } catch (\Throwable $e) {
                Log::error("[Tracksolid Track Sync] Error formatting track for IMEI {$imei}: " . $e->getMessage());
                $stats['errors'][] = "IMEI {$imei}: " . $e->getMessage();
            }
        }

        if (!empty($insertData)) {
            try {
                $stats['total_inserted'] += $this->flushTrackRows(array_values($insertData));
            } catch (\Throwable $e) {
                Log::error("[Tracksolid Track Sync] Error saving batch tracks for IMEI {$imei}: " . $e->getMessage());
                $stats['errors'][] = "IMEI {$imei}: " . $e->getMessage();
            }
        }

        return $stats;
    }

    /**
     * Muat mapping IMEI -> (device_id, device_name) sekali per sinkronisasi agar bebas N+1 query.
     *
     * @return array<string, array{device_id: string, device_name: string}>
     */
    private function loadDeviceMapByImei(): array
    {
        $map = [];
        $devices = Device::whereRaw('LENGTH(device_id) >= 15 OR imei IS NOT NULL')
            ->get(['device_id', 'imei', 'device_name']);

        foreach ($devices as $d) {
            $devId = trim((string) $d->device_id);
            $name = trim((string) ($d->device_name ?: $devId));
            $entry = ['device_id' => $devId, 'device_name' => $name];

            if (!empty($d->imei)) {
                $map[trim((string) $d->imei)] = $entry;
            }
            if ($devId !== '') {
                $map[$devId] = $entry;
            }
        }

        return $map;
    }

    /**
     * Filter duplikasi (device_id, gps_time) lalu insertOrIgnore per batch.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    private function flushTrackRows(array $rows): int
    {
        if (empty($rows)) {
            return 0;
        }

        $totalInserted = 0;

        foreach (array_chunk($rows, 500) as $chunk) {
            $deviceIds = array_values(array_unique(array_column($chunk, 'device_id')));
            $gpsTimes = array_values(array_unique(array_column($chunk, 'gps_time')));

            $existing = DB::table('gps_tracks_raw')
                ->whereIn('device_id', $deviceIds)
                ->whereIn('gps_time', $gpsTimes)
                ->get(['device_id', 'gps_time']);

            $existingMap = [];
            foreach ($existing as $ex) {
                $existingMap[$ex->device_id . '|' . $ex->gps_time] = true;
            }

            $filtered = array_values(array_filter(
                $chunk,
                static fn ($r) => !isset($existingMap[$r['device_id'] . '|' . $r['gps_time']])
            ));

            if (!empty($filtered)) {
                $totalInserted += DB::table('gps_tracks_raw')->insertOrIgnore($filtered);
            }
        }

        return $totalInserted;
    }

    private function isQuotaOrFrequencyError(string $message, mixed $code): bool
    {
        $lower = strtolower($message);
        foreach (['frequency is too high', 'too high today', 'rate limit', 'quota', 'too frequent'] as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }
        return in_array((int) $code, [1006, 1008, 1012, 10082, 10129], true);
    }
}
