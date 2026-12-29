<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\TracksolidTrackService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PullTracksolidTracksCommand extends Command
{
    /**
     * Mode default 'live' memanggil jimi.user.device.location.list (1 request untuk semua unit).
     * Mode 'history' memanggil jimi.device.track.list per IMEI dan dibatasi dengan cooldown kuota.
     */
    protected $signature = 'vss:pull-tracksolid-tracks {imei?} {--hours=1} {--mode=live : live (1-call location.list) or history (per-IMEI track.list)}';

    protected $description = 'Pull Tracksolid GPS positions efficiently (live location.list batch or rate-safe history backfill)';

    public function handle(TracksolidTrackService $trackService): int
    {
        $imei = $this->argument('imei');
        $mode = strtolower(trim((string) $this->option('mode'))) ?: 'live';

        // Default polling semua unit: 1 API call jimi.user.device.location.list (hemat kuota harian)
        if (!$imei && $mode !== 'history') {
            $stats = $trackService->syncAllLiveLocations();

            if (!empty($stats['errors'])) {
                foreach ($stats['errors'] as $error) {
                    $this->warn("Tracksolid live warning: {$error}");
                }
            }

            $this->info("Tracksolid Live Location Sync selesai. Fetched: {$stats['total_fetched']}, Inserted: {$stats['total_inserted']}");
            Log::info('[Tracksolid Live Sync] Completed', [
                'fetched'  => $stats['total_fetched'],
                'inserted' => $stats['total_inserted'],
                'errors'   => $stats['errors'],
            ]);

            return empty($stats['errors']) ? self::SUCCESS : self::FAILURE;
        }

        // Mode history (per-IMEI jimi.device.track.list) dilindungi cooldown kuota harian
        if (Cache::has('tracksolid_track_list_cooldown')) {
            $msg = 'Skip jimi.device.track.list: sedang cooldown karena batas frekuensi harian Tracksolid.';
            $this->warn($msg);
            Log::warning('[Track Pull] ' . $msg);
            return self::SUCCESS;
        }

        $hours = max(1, (int) $this->option('hours'));
        $endTime = Carbon::now('UTC');
        $beginTime = $endTime->copy()->subHours($hours);

        $endTimeStr = $endTime->format('Y-m-d H:i:s');
        $beginTimeStr = $beginTime->format('Y-m-d H:i:s');

        $this->info("Starting Tracksolid History Track Pull ({$beginTimeStr} to {$endTimeStr} UTC)");

        if ($imei) {
            $devices = Device::where('imei', $imei)->orWhere('device_id', $imei)->get();
            if ($devices->isEmpty()) {
                $this->error("Device with IMEI/ID {$imei} not found in local DB.");
                return self::FAILURE;
            }
        } else {
            // Pull only Tracksolid devices (15+ digit numeric IMEI), skip Howen units
            $devices = Device::whereIn('status', ['active', '1', 1])
                ->whereRaw('LENGTH(device_id) >= 15')
                ->whereRaw("device_id REGEXP '^[0-9]{15,}$'")
                ->get();
            $this->info("Found {$devices->count()} active Tracksolid devices.");
        }

        $totalFetched = 0;
        $totalInserted = 0;

        foreach ($devices as $device) {
            $targetImei = trim((string) ($device->imei ?: $device->device_id));
            if ($targetImei === '') {
                continue;
            }

            $stats = $trackService->syncTracks($targetImei, $beginTimeStr, $endTimeStr);
            $totalFetched += $stats['total_fetched'];
            $totalInserted += $stats['total_inserted'];

            if (!empty($stats['errors'])) {
                foreach ($stats['errors'] as $error) {
                    $this->error("  Error ({$targetImei}): {$error}");
                }
            }

            if (!empty($stats['quota_limited'])) {
                Cache::put('tracksolid_track_list_cooldown', true, now()->addMinutes(90));
                $this->warn('Tracksolid track.list frequency limit reached — menghentikan sisa batch dan aktifkan cooldown 90 menit.');
                Log::warning('[Track Pull] Quota/frequency limit hit on jimi.device.track.list; aborted loop with 90m cooldown.');
                break;
            }

            usleep(350000); // 350ms antar request history
        }

        $this->info("History Track Pull Completed! Fetched: {$totalFetched}, Inserted: {$totalInserted}");
        Log::info("[Track Pull] History completed. Fetched: {$totalFetched}, Inserted: {$totalInserted}");

        return self::SUCCESS;
    }
}
