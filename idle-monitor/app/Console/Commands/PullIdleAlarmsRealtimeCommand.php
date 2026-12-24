<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\ProcessIdleAlarmJob;
use App\Models\SystemSetting;
use App\Models\AlarmRaw;
use App\Models\IdleAlarm;
use App\Services\UnifiedTelemetryService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PullIdleAlarmsRealtimeCommand extends Command
{
    protected $signature = 'howen:pull-alarms-realtime 
                            {--hours=24 : Look back hours (default: last 24 hours = 2 days)}
                            {--minutes=0 : Look back minutes (overrides --hours when > 0)}
                            {--begin= : Custom begin time WITA (YYYY-MM-DD HH:MM:SS)}
                            {--end= : Custom end time WITA (YYYY-MM-DD HH:MM:SS)}';
    
    protected $description = 'Pull real-time idle alarm data with minimal pages to avoid Howen 10129 rate limits';

    public function handle()
    {
        try {
            $minutes = (int) $this->option('minutes');
            $hours = (int) $this->option('hours') ?: 2;
            $customBegin = $this->option('begin');
            $customEnd = $this->option('end');
            $appTz = config('app.timezone', 'Asia/Makassar');

            if ($customBegin) {
                $beginTime = Carbon::parse($customBegin, $appTz);
                $endTime = $customEnd ? Carbon::parse($customEnd, $appTz) : now($appTz);
                $windowLabel = 'custom range';
            } elseif ($minutes > 0) {
                $beginTime = now($appTz)->subMinutes($minutes);
                $endTime = now($appTz);
                $windowLabel = "last {$minutes} minutes";
            } else {
                $beginTime = now($appTz)->subHours($hours);
                $endTime = now($appTz);
                $windowLabel = "last {$hours} hours";
            }

            $this->info("🔄 Real-time pull ({$windowLabel})");
            $this->info("   Range: {$beginTime->format('Y-m-d H:i')} → {$endTime->format('Y-m-d H:i')}");
            Log::info("🔄 [REALTIME PULL] Started pulling alarms", [
                'window' => $windowLabel,
                'range' => "{$beginTime->format('Y-m-d H:i')} -> {$endTime->format('Y-m-d H:i')}"
            ]);

            // Fetch data secara sequential dengan delay 1 detik per halaman (anti rate-limit)
            $service = new \App\Services\HowenAlarmService();

            $this->info("   📡 Fetching pages 1–20 (sequential, 1s delay/page)...");
            $allAlarms = $service->fetchAlarmsParallel(
                1,
                20, // Max 20 halaman @ 100 record = 2000 alarms
                100, // Kurangi pageCount 100 agar server tidak timeout
                $beginTime->toDateTimeString(),
                $endTime->toDateTimeString()
            );

            if (empty($allAlarms)) {
                $this->info("   ℹ️ No new alarms in last {$hours} hours");
                Log::info("ℹ️ [REALTIME PULL] No alarms returned from API");
                SystemSetting::set('last_realtime_pull', now()->toDateTimeString());
                SystemSetting::set('last_alarm_sync', $endTime->toDateTimeString());
                return 0;
            }

            $this->info("   ✅ Fetched " . count($allAlarms) . " records");

            // Store to alarm_raw & unified alarm_events (+ geofence_logs bila terkait fence/area)
            $inserted = 0;
            $unifiedBatch = [];
            foreach ($allAlarms as $alarm) {
                $mapped = $this->mapAlarmData($alarm);
                $deviceId = $mapped['device_id'] ?? ($alarm['deviceguid'] ?? $alarm['deviceID'] ?? $alarm['deviceId'] ?? $alarm['device_id'] ?? null);
                if (!$deviceId) continue;

                AlarmRaw::updateOrCreate(
                    ['guid' => $alarm['guid'] ?? uniqid()],
                    $mapped
                );
                $inserted++;

                $gpsParts = !empty($mapped['start_gps']) && str_contains((string) $mapped['start_gps'], ',')
                    ? explode(',', (string) $mapped['start_gps'])
                    : [null, null];

                $unifiedBatch[] = [
                    'device_id'   => (string) $deviceId,
                    'device_name' => $mapped['device_name'] ?? null,
                    'ec'          => (string) ($mapped['alarm_type'] ?? '0'),
                    'alarm_name'  => $alarm['alarmTypeName'] ?? ($alarm['alarmtypeStr'] ?? ('Alarm-' . ($mapped['alarm_type'] ?? '0'))),
                    'event_time'  => $mapped['start_time'],
                    'end_time'    => $mapped['end_time'],
                    'lat'         => is_numeric($gpsParts[1] ?? null) ? (float) $gpsParts[1] : null,
                    'lon'         => is_numeric($gpsParts[0] ?? null) ? (float) $gpsParts[0] : null,
                    'speed'       => $mapped['start_speed'] ?? null,
                    'duration'    => (int) ($mapped['duration_seconds'] ?? 0),
                    'detail'      => $mapped['alarm_value'] ?? null,
                    'source'      => 'howen_rest',
                    'raw_json'    => $alarm,
                ];
            }

            if (!empty($unifiedBatch)) {
                app(UnifiedTelemetryService::class)->recordAlarmEvents($unifiedBatch);
            }

            $this->info("   💾 Stored {$inserted} records to alarm_raw");
            Log::info("✅ [REALTIME PULL] Fetched " . count($allAlarms) . " records, stored {$inserted} records to alarm_raw");

            // Process idle alarms in real-time immediately (inline + dispatch)
            if ($inserted > 0) {
                ProcessIdleAlarmJob::dispatch();
                try {
                    (new ProcessIdleAlarmJob())->handle();
                    Log::info("⚡ [REALTIME PULL] Inline ProcessIdleAlarmJob executed successfully");
                } catch (\Throwable $ex) {
                    Log::warning("⚠️ [REALTIME PULL] Inline ProcessIdleAlarmJob warning: " . $ex->getMessage());
                }
            }

            // ✅ Update both timestamps so next pull doesn't re-import the same data
            SystemSetting::set('last_realtime_pull', now()->toDateTimeString());
            SystemSetting::set('last_alarm_sync', $endTime->toDateTimeString());

            $this->info("   ✅ Real-time pull completed\n");
            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
            Log::error("❌ [REALTIME PULL] Error: " . $e->getMessage());
            return 1;
        }
    }

    private function mapAlarmData($alarm)
    {
        $alarmState = $alarm['alarmState'] ?? $alarm['alarm_state'] ?? null;
        $alarmValue = $alarm['alarmvalue'] ?? $alarm['alarmValue'] ?? '';
        $endDetail = $alarm['endDetail'] ?? $alarm['end_detail'] ?? '';
        
        // ✅ CORRECT LOGIC: Parse dur dari alarmvalue (start_detail)
        // Howen menggunakan dur dari alarmvalue sebagai Duration yang ditampilkan
        // Setiap record adalah snapshot independent dengan dur yang sudah dihitung
        $durationFromStart = 0;
        if (preg_match('/dur[:\s]*(\d+)/', $alarmValue, $m)) {
            $durationFromStart = (int)$m[1];
        }
        
        // ✅ Fallback: Parse dur dari endDetail
        $durationFromEnd = 0;
        if (preg_match('/dur[:\s]*(\d+)/', $endDetail, $m)) {
            $durationFromEnd = (int)$m[1];
        }
        
        // ✅ Duration = dari alarmvalue (start_detail) seperti logic Howen
        // Prioritas: alarmvalue > endDetail > alarmTimeLength
        $duration = $durationFromStart > 0 
                    ? $durationFromStart 
                    : ($durationFromEnd > 0 
                        ? $durationFromEnd 
                        : (int)($alarm['alarmTimeLength'] ?? 0));
        
        $guid = $alarm['guid'] ?? $alarm['id'] ?? uniqid();
        $deviceId = $alarm['deviceguid'] ?? $alarm['deviceno'] ?? $alarm['deviceID'] ?? $alarm['device_id'] ?? null;
        $deviceName = $alarm['deviceName'] ?? $alarm['devicename'] ?? $alarm['device_name'] ?? null;
        $alarmType = $alarm['alarmtype'] ?? $alarm['alarmType'] ?? $alarm['alarm_type'] ?? null;
        $alarmState = $alarm['alarmState'] ?? $alarm['alarmstate'] ?? $alarm['alarm_state'] ?? 0;

        $appTz = config('app.timezone', 'Asia/Makassar');

        // MDVR Device Event Timestamp (already WITA / UTC+8)
        $parseDeviceWita = function($timeStr) use ($appTz) {
            if (empty($timeStr)) return null;
            try {
                return \Carbon\Carbon::parse($timeStr, $appTz)->toDateTimeString();
            } catch (\Exception $e) {
                return $timeStr;
            }
        };

        // Howen CMS Server Log Timestamp (WIB / UTC+7 -> convert to WITA / UTC+8)
        $parseHowenServerWib = function($timeStr) use ($appTz) {
            if (empty($timeStr)) return null;
            try {
                return \Carbon\Carbon::parse($timeStr, 'Asia/Jakarta')
                    ->setTimezone($appTz)
                    ->toDateTimeString();
            } catch (\Exception $e) {
                return $timeStr;
            }
        };

        $rawStartTime  = $alarm['createtime'] ?? $alarm['startAlarmTimeStr'] ?? $alarm['start_time'] ?? null;
        $rawEndTime    = $alarm['endTime']    ?? $alarm['endAlarmTimeStr']   ?? $alarm['end_time']   ?? null;
        $rawReportTime = $alarm['reportTime'] ?? $alarm['report_time']       ?? null;

        $startTime  = $parseDeviceWita($rawStartTime);
        $endTime    = $parseDeviceWita($rawEndTime);
        $reportTime = $rawReportTime ? $parseHowenServerWib($rawReportTime) : $startTime;

        // If end_time is empty, calculate end_time from start_time + duration
        if (empty($endTime) && !empty($startTime) && $duration > 0) {
            $endTime = \Carbon\Carbon::parse($startTime)->addSeconds($duration)->toDateTimeString();
        }

        return [
            'guid'             => $guid,
            'device_id'        => $deviceId,
            'device_name'      => $deviceName,
            'alarm_type'       => $alarmType,
            'alarm_value'      => $alarmValue,
            'alarm_state'      => $alarmState,
            'start_time'       => $startTime,
            'end_time'         => $endTime,
            'start_gps'        => $alarm['alarmGps']  ?? $alarm['start_gps'] ?? null,
            'end_gps'          => $alarm['endGps']    ?? $alarm['end_gps']   ?? null,
            'start_speed'      => (float)($alarm['speed']    ?? $alarm['start_speed'] ?? 0),
            'end_speed'        => (float)($alarm['endSpeed'] ?? $alarm['end_speed']   ?? 0),
            'report_time'      => $reportTime,
            'duration_seconds' => $duration,
            'start_detail'     => $alarmValue,
            'end_detail'       => $endDetail ?: null,
            'raw_json'         => json_encode($alarm),
        ];
    }
}
