<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\UnifiedTelemetryService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PullTracksolidGeofenceCommand extends Command
{
    protected $signature = 'vss:pull-tracksolid-geofence {imei?} {--hours=2 : Lookback hours in UTC}';
    protected $description = 'Pull geofence enter/exit/duration reports from Tracksolid API (jimi.open.platform.fence.duration) into geofence_logs';

    public function handle(UnifiedTelemetryService $telemetryService): int
    {
        $imeiArg = $this->argument('imei');
        $hours = max(1, (int) $this->option('hours'));

        // Tracksolid API mewajibkan end_time lebih awal dari waktu server saat ini
        $endUtc = Carbon::now('UTC')->subSeconds(5);
        $beginUtc = $endUtc->copy()->subHours($hours);

        $beginStr = $beginUtc->format('Y-m-d H:i:s');
        $endStr = $endUtc->format('Y-m-d H:i:s');

        if ($imeiArg) {
            $imeis = [$imeiArg];
        } else {
            // Gunakan panjang digit >= 15 (IMEI Tracksolid murni); JANGAN pakai perbandingan string '>= 800...'
            // karena ID Howen 8-10 digit yang diawali '8' atau '9' ikut cocok secara alfabetis.
            $imeis = Device::whereIn('status', ['active', '1', 1])
                ->whereRaw('LENGTH(device_id) >= 15')
                ->whereRaw("device_id REGEXP '^[0-9]{15,}$'")
                ->get(['device_id', 'imei'])
                ->map(function ($d) {
                    $imei = trim((string) ($d->imei ?? ''));
                    $devId = trim((string) $d->device_id);
                    return (preg_match('/^[0-9]{15,}$/', $imei) === 1) ? $imei : $devId;
                })
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        if (empty($imeis)) {
            $this->info('Tidak ada unit Tracksolid aktif untuk ditarik geofence.');
            return self::SUCCESS;
        }

        $totalFetched = 0;
        $totalInserted = 0;

        foreach (array_chunk($imeis, 50) as $chunk) {
            $stats = $telemetryService->syncTracksolidGeofence(implode(',', $chunk), $beginStr, $endStr);
            $errors = $stats['errors'] ?? [];

            // Jika batch 50 ditolak karena ada 1+ IMEI bukan milik akun Tracksolid ini,
            // pecah menjadi per-unit agar unit lain yang valid tetap tertarik geofence-nya.
            $hasAlienDeviceErr = collect($errors)->contains(
                fn ($e) => str_contains((string) $e, '存在不是对应用户下的设备') || str_contains(strtolower((string) $e), 'not belong')
            );

            if ($hasAlienDeviceErr && count($chunk) > 1) {
                $this->warn('Batch 50 berisi unit di luar akun Tracksolid; fallback tarik per-unit...');
                foreach ($chunk as $singleImei) {
                    $singleStats = $telemetryService->syncTracksolidGeofence($singleImei, $beginStr, $endStr);
                    $totalFetched += $singleStats['total_fetched'] ?? 0;
                    $totalInserted += $singleStats['total_inserted'] ?? 0;
                    if (!empty($singleStats['errors'])) {
                        $this->warn("Skip/Warn IMEI {$singleImei}: " . implode('; ', $singleStats['errors']));
                    }
                    usleep(120000);
                }
                continue;
            }

            $totalFetched += $stats['total_fetched'] ?? 0;
            $totalInserted += $stats['total_inserted'] ?? 0;

            if (!empty($errors)) {
                foreach ($errors as $err) {
                    $this->warn("Geofence batch warning: {$err}");
                }
            }
            usleep(200000);
        }

        Log::info("[Tracksolid Geofence] Pull selesai ({$beginStr}..{$endStr} UTC) | Fetched: {$totalFetched} | Inserted: {$totalInserted}");
        $this->info("Tracksolid Geofence selesai. Fetched: {$totalFetched}, Inserted: {$totalInserted}");

        return self::SUCCESS;
    }
}
