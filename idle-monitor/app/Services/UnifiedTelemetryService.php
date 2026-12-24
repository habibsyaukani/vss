<?php

namespace App\Services;

use App\Models\AlarmEvent;
use App\Models\Device;
use App\Models\GeofenceLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UnifiedTelemetryService
{
    private TracksolidApiService $tracksolidApi;

    public function __construct(?TracksolidApiService $tracksolidApi = null)
    {
        $this->tracksolidApi = $tracksolidApi ?? app(TracksolidApiService::class);
    }

    /**
     * Simpan event alarm dari Howen / Tracksolid ke tabel terpadu alarm_events
     * dan otomatis teruskan ke geofence_logs bila event berkaitan dengan geofence/area.
     *
     * @param array<int, array<string, mixed>> $items
     */
    public function recordAlarmEvents(array $items): int
    {
        if (empty($items)) {
            return 0;
        }

        $tz = config('app.timezone', 'Asia/Makassar');
        $nowStr = now($tz)->toDateTimeString();
        $alarmRows = [];
        $fenceLogs = [];

        foreach ($items as $item) {
            $deviceId = trim((string) ($item['device_id'] ?? ''));
            $ec = trim((string) ($item['ec'] ?? ''));
            if ($deviceId === '' || $ec === '') {
                continue;
            }

            $ts = isset($item['t']) ? (int) $item['t'] : 0;
            $eventTimeStr = !empty($item['event_time']) ? (string) $item['event_time'] : null;

            if ($ts <= 0 && $eventTimeStr !== null) {
                try {
                    $ts = Carbon::parse($eventTimeStr, $tz)->timestamp;
                } catch (\Throwable $e) {
                    $ts = 0;
                }
            }
            if ($ts <= 0) {
                continue;
            }
            if ($eventTimeStr === null) {
                $eventTimeStr = Carbon::createFromTimestamp($ts, $tz)->format('Y-m-d H:i:s');
            }

            $alarmName = isset($item['alarm_name']) ? mb_substr(trim((string) $item['alarm_name']), 0, 128) : null;
            $source = mb_substr(trim((string) ($item['source'] ?? 'howen')), 0, 24);
            $rawJson = $item['raw_json'] ?? null;
            if (is_array($rawJson)) {
                $rawJson = json_encode($rawJson);
            }

            $alarmRows[] = [
                'device_id'  => mb_substr($deviceId, 0, 64),
                't'          => $ts,
                'ec'         => mb_substr($ec, 0, 64),
                'alarm_name' => $alarmName,
                'event_time' => $eventTimeStr,
                'lat'        => isset($item['lat']) && is_numeric($item['lat']) ? (float) $item['lat'] : null,
                'lon'        => isset($item['lon']) && is_numeric($item['lon']) ? (float) $item['lon'] : null,
                'speed'      => isset($item['speed']) && is_numeric($item['speed']) ? round((float) $item['speed'], 2) : null,
                'acc_state'  => isset($item['acc_state']) && $item['acc_state'] !== null ? (int) $item['acc_state'] : null,
                'duration'   => max(0, (int) ($item['duration'] ?? 0)),
                'source'     => $source,
                'raw_json'   => $rawJson,
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ];

            if ($this->isFenceAlarm($ec, $alarmName, $item['detail'] ?? $rawJson)) {
                $endTimeStr = !empty($item['end_time']) ? (string) $item['end_time'] : null;
                $exitT = null;
                if ($endTimeStr !== null) {
                    try {
                        $exitT = Carbon::parse($endTimeStr, $tz)->timestamp;
                    } catch (\Throwable $e) {
                        $exitT = null;
                    }
                } elseif (!empty($item['duration']) && (int) $item['duration'] > 0) {
                    $exitT = $ts + (int) $item['duration'];
                    $endTimeStr = Carbon::createFromTimestamp($exitT, $tz)->format('Y-m-d H:i:s');
                }

                $fenceLogs[] = [
                    'device_id'        => $deviceId,
                    'device_name'      => $item['device_name'] ?? null,
                    'fence_name'       => $item['fence_name'] ?? ($alarmName ?: ('EC-' . $ec)),
                    'event_type'       => $item['fence_event_type'] ?? $this->inferFenceEventType($alarmName, $ec),
                    'enter_time'       => $eventTimeStr,
                    'exit_time'        => $endTimeStr,
                    'enter_t'          => $ts,
                    'exit_t'           => $exitT,
                    'duration_seconds' => max(0, (int) ($item['duration'] ?? 0)),
                    'lat'              => isset($item['lat']) && is_numeric($item['lat']) ? (float) $item['lat'] : null,
                    'lon'              => isset($item['lon']) && is_numeric($item['lon']) ? (float) $item['lon'] : null,
                    'source'           => $source,
                    'raw_json'         => $rawJson,
                ];
            }
        }

        $saved = 0;
        foreach (array_chunk($alarmRows, 300) as $chunk) {
            try {
                $saved += AlarmEvent::insertOrIgnore($chunk);
            } catch (\Throwable $e) {
                Log::warning('[UnifiedTelemetry] Failed saving alarm_events chunk: ' . $e->getMessage());
            }
        }

        if (!empty($fenceLogs)) {
            $this->recordGeofenceLogs($fenceLogs);
        }

        return $saved;
    }

    /**
     * Simpan log geofence terpadu (Tracksolid & Howen) dengan deduplikasi event_key.
     *
     * @param array<int, array<string, mixed>> $logs
     */
    public function recordGeofenceLogs(array $logs): int
    {
        if (empty($logs)) {
            return 0;
        }

        $tz = config('app.timezone', 'Asia/Makassar');
        $nowStr = now($tz)->toDateTimeString();
        $rows = [];

        foreach ($logs as $log) {
            $deviceId = trim((string) ($log['device_id'] ?? ''));
            $source = mb_substr(trim((string) ($log['source'] ?? 'tracksolid')), 0, 24);
            if ($deviceId === '') {
                continue;
            }

            $fenceName = isset($log['fence_name']) ? mb_substr(trim((string) $log['fence_name']), 0, 120) : null;
            $eventType = mb_substr(strtoupper(trim((string) ($log['event_type'] ?? 'DURATION'))), 0, 32);

            $enterT = isset($log['enter_t']) && $log['enter_t'] !== null ? (int) $log['enter_t'] : null;
            $exitT = isset($log['exit_t']) && $log['exit_t'] !== null ? (int) $log['exit_t'] : null;

            $enterTime = !empty($log['enter_time']) ? (string) $log['enter_time'] : ($enterT ? Carbon::createFromTimestamp($enterT, $tz)->format('Y-m-d H:i:s') : null);
            $exitTime = !empty($log['exit_time']) ? (string) $log['exit_time'] : ($exitT ? Carbon::createFromTimestamp($exitT, $tz)->format('Y-m-d H:i:s') : null);

            $dur = max(0, (int) ($log['duration_seconds'] ?? 0));
            if ($dur === 0 && $enterT && $exitT && $exitT >= $enterT) {
                $dur = $exitT - $enterT;
            }

            $rawJson = $log['raw_json'] ?? null;
            if (is_array($rawJson)) {
                $rawJson = json_encode($rawJson);
            }

            $eventKey = md5(implode('|', [
                $source,
                $deviceId,
                $fenceName ?? '',
                $eventType,
                (string) ($enterT ?? 0),
                (string) ($exitT ?? 0),
            ]));

            $rows[$eventKey] = [
                'event_key'        => $eventKey,
                'device_id'        => mb_substr($deviceId, 0, 64),
                'device_name'      => isset($log['device_name']) ? mb_substr(trim((string) $log['device_name']), 0, 128) : null,
                'fence_name'       => $fenceName,
                'event_type'       => $eventType,
                'enter_time'       => $enterTime,
                'exit_time'        => $exitTime,
                'enter_t'          => $enterT,
                'exit_t'           => $exitT,
                'duration_seconds' => $dur,
                'lat'              => isset($log['lat']) && is_numeric($log['lat']) ? (float) $log['lat'] : null,
                'lon'              => isset($log['lon']) && is_numeric($log['lon']) ? (float) $log['lon'] : null,
                'source'           => $source,
                'raw_json'         => $rawJson,
                'created_at'       => $nowStr,
                'updated_at'       => $nowStr,
            ];
        }

        $saved = 0;
        foreach (array_chunk(array_values($rows), 300) as $chunk) {
            try {
                $saved += GeofenceLog::insertOrIgnore($chunk);
            } catch (\Throwable $e) {
                Log::warning('[UnifiedTelemetry] Failed saving geofence_logs chunk: ' . $e->getMessage());
            }
        }

        return $saved;
    }

    /**
     * Tarik laporan durasi geofence dari Tracksolid (jimi.open.platform.fence.duration).
     */
    public function syncTracksolidGeofence(string $imeisCsv, string $beginUtc, string $endUtc): array
    {
        $stats = [
            'total_fetched'  => 0,
            'total_inserted' => 0,
            'errors'         => [],
        ];

        $tz = config('app.timezone', 'Asia/Makassar');
        $deviceMap = Device::whereRaw('LENGTH(device_id) >= 15 OR imei IS NOT NULL')
            ->get(['device_id', 'imei', 'device_name']);
        $idByImei = [];
        foreach ($deviceMap as $d) {
            if (!empty($d->imei)) {
                $idByImei[(string) $d->imei] = (string) $d->device_id;
            }
            $idByImei[(string) $d->device_id] = (string) $d->device_id;
        }

        $pageSize = 200;
        $startRow = 0;
        $maxPages = 10;

        for ($page = 0; $page < $maxPages; $page++) {
            $response = $this->tracksolidApi->callApi('jimi.open.platform.fence.duration', [
                'account'    => env('TRACKSOLID_USERNAME'),
                'imeis'      => $imeisCsv,
                'start_time' => $beginUtc,
                'end_time'   => $endUtc,
                'start_row'  => $startRow,
                'page_size'  => $pageSize,
            ]);

            if (!($response['success'] ?? false)) {
                $stats['errors'][] = $response['message'] ?? 'Tracksolid fence.duration failed';
                break;
            }

            $rows = $response['data']['rows'] ?? ($response['result']['rows'] ?? ($response['result'] ?? []));
            if (!is_array($rows) || empty($rows)) {
                break;
            }

            $stats['total_fetched'] += count($rows);
            $fenceBatch = [];
            $alarmBatch = [];

            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $imei = trim((string) ($row['imei'] ?? ''));
                if ($imei === '') {
                    continue;
                }
                $canonicalId = $idByImei[$imei] ?? $imei;

                $enterCarbon = !empty($row['enterTime'])
                    ? Carbon::parse((string) $row['enterTime'], 'UTC')->setTimezone($tz)
                    : null;
                $exitCarbon = !empty($row['exitTime'])
                    ? Carbon::parse((string) $row['exitTime'], 'UTC')->setTimezone($tz)
                    : null;

                $enterT = $enterCarbon?->timestamp;
                $exitT = $exitCarbon?->timestamp;
                $dur = max(0, (int) ($row['duration'] ?? $row['durSecond'] ?? 0));
                if ($dur === 0 && $enterT && $exitT && $exitT >= $enterT) {
                    $dur = $exitT - $enterT;
                }

                $fenceName = trim((string) ($row['fenceName'] ?? $row['geoFenceName'] ?? 'Geofence'));

                $fenceBatch[] = [
                    'device_id'        => $canonicalId,
                    'device_name'      => $row['deviceName'] ?? null,
                    'fence_name'       => $fenceName,
                    'event_type'       => ($enterT && $exitT) ? 'DURATION' : ($enterT ? 'ENTER' : 'EXIT'),
                    'enter_time'       => $enterCarbon?->format('Y-m-d H:i:s'),
                    'exit_time'        => $exitCarbon?->format('Y-m-d H:i:s'),
                    'enter_t'          => $enterT,
                    'exit_t'           => $exitT,
                    'duration_seconds' => $dur,
                    'lat'              => $row['lat'] ?? null,
                    'lon'              => $row['lng'] ?? ($row['lon'] ?? null),
                    'source'           => 'tracksolid',
                    'raw_json'         => $row,
                ];

                if ($enterT) {
                    $alarmBatch[] = [
                        'device_id'  => $canonicalId,
                        't'          => $enterT,
                        'ec'         => 'fence_duration',
                        'alarm_name' => 'Geofence: ' . $fenceName,
                        'event_time' => $enterCarbon->format('Y-m-d H:i:s'),
                        'lat'        => $row['lat'] ?? null,
                        'lon'        => $row['lng'] ?? ($row['lon'] ?? null),
                        'duration'   => $dur,
                        'source'     => 'tracksolid_rest',
                        'raw_json'   => $row,
                    ];
                }
            }

            if (!empty($fenceBatch)) {
                $stats['total_inserted'] += $this->recordGeofenceLogs($fenceBatch);
            }
            if (!empty($alarmBatch)) {
                $this->recordAlarmEvents($alarmBatch);
            }

            if (count($rows) < $pageSize) {
                break;
            }
            $startRow += $pageSize;
        }

        return $stats;
    }

    private function isFenceAlarm(string $ec, ?string $alarmName, mixed $detail): bool
    {
        $ecLower = strtolower($ec);
        if (in_array($ecLower, ['inoutfence', 'enterfence', 'exitfence', 'fence', 'geofence'], true)) {
            return true;
        }

        $haystack = strtolower((string) ($alarmName ?? '') . ' ' . (is_string($detail) ? $detail : ''));
        foreach (['fence', 'geofence', 'in_out', 'enter_area', 'exit_area', 'zona', 'area'] as $kw) {
            if (str_contains($haystack, $kw)) {
                return true;
            }
        }

        return false;
    }

    private function inferFenceEventType(?string $alarmName, string $ec): string
    {
        $hay = strtolower(($alarmName ?? '') . ' ' . $ec);
        if (str_contains($hay, 'exit') || str_contains($hay, 'out') || str_contains($hay, 'keluar')) {
            return 'EXIT';
        }
        if (str_contains($hay, 'enter') || str_contains($hay, 'in') || str_contains($hay, 'masuk')) {
            return 'ENTER';
        }
        return 'DURATION';
    }
}
