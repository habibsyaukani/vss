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
            $imeis = Device::whereIn('status', ['active', '1', 1])
                ->where(function ($q) {
                    $q->whereRaw('LENGTH(device_id) >= 15')
                        ->orWhere('device_id', '>=', '800000000000000');
                })
                ->get(['device_id', 'imei'])
                ->map(fn ($d) => trim((string) ($d->imei ?: $d->device_id)))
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
            $totalFetched += $stats['total_fetched'] ?? 0;
            $totalInserted += $stats['total_inserted'] ?? 0;

            if (!empty($stats['errors'])) {
                foreach ($stats['errors'] as $err) {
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
