<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\DB;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     * 
     * ⚠️ IMPORTANT: Keep this clean and simple!
     * - No duplicate jobs
     * - Clear comments
     * - Easy to understand
     */
    protected function schedule(Schedule $schedule): void
    {
        // ========================================
        // 🔐 AUTHENTICATION
        // ========================================
        
        // Howen test-auth scheduler disabled in production.

        // ========================================
        // 📊 DATA SYNCHRONIZATION
        // ========================================
        
        // Sync device list from Howen API every 1 hour
        $schedule->job(new \App\Jobs\SyncDeviceJob())
            ->hourly()
            ->withoutOverlapping()
            ->description('Sync device list from Howen API');

        // ========================================
        // 🚨 ALARM DATA PULL (REAL-TIME)
        // ========================================
        
        // ✅ HOWEN: Pull alarm data every 5 minutes (last 45 minutes — ~5-6 pages agar tidak kena 10129)
        $schedule->command('howen:pull-alarms-realtime', [
            '--minutes' => 45,
        ])
            ->everyFiveMinutes()
            ->withoutOverlapping(5)
            ->runInBackground()
            ->description('Pull Howen alarm data (real-time, last 45 minutes)');

        // ✅ HOWEN: Process idle alarms every 3 minutes
        $schedule->command('howen:process-idle-alarms')
            ->everyThreeMinutes()
            ->withoutOverlapping(5)
            ->runInBackground()
            ->description('Process Howen idle alarms (analyze duration)');

        // ✅ PRIMARY: Pull Tracksolid alarms every 3 minutes (last 1 day)
        $schedule->command('pull:tracksolid-alarms', [
            '--days' => 1,
        ])
            ->everyThreeMinutes()
            ->withoutOverlapping(5)
            ->runInBackground()
            ->description('Pull Tracksolid alarm data (real-time, last 1 day)');

        // ✅ PRIMARY: Pull ALL Tracksolid live locations in 1 single API call every 2 minutes (jimi.user.device.location.list)
        $schedule->command('vss:pull-tracksolid-tracks', [
            '--mode' => 'live',
        ])
            ->everyTwoMinutes()
            ->withoutOverlapping(4)
            ->runInBackground()
            ->description('Pull all Tracksolid live locations in 1 batch request (quota-safe)');

        // ✅ BACKFILL: Pull Tracksolid per-IMEI track history only 4x/day (jimi.device.track.list) to stay far below daily quota
        $schedule->command('vss:pull-tracksolid-tracks', [
            '--mode' => 'history',
            '--hours' => 3,
        ])
            ->cron('30 5,11,17,23 * * *')
            ->withoutOverlapping(20)
            ->runInBackground()
            ->description('Low-frequency Tracksolid history backfill (4x/day, quota-safe)');

        // ✅ PRIMARY: Pull Tracksolid geofence reports every 5 minutes (last 2 hours)
        $schedule->command('vss:pull-tracksolid-geofence', [
            '--hours' => 2,
        ])
            ->everyFiveMinutes()
            ->withoutOverlapping(5)
            ->runInBackground()
            ->description('Pull Tracksolid geofence logs into geofence_logs');

        // ✅ FALLBACK REST: Pull Howen GPS tracks every 10 minutes offset +2m (WS sudah real-time, jeda agar tidak bentrok 10129 dengan alarm pull)
        $schedule->command('vss:pull-gps-tracks --hours=1 --howen-only')
            ->cron('2,12,22,32,42,52 * * * *')
            ->withoutOverlapping(10)
            ->runInBackground()
            ->description('Pull Howen GPS track data fallback (every 10 minutes, offset +2m)');

        // 📊 DATA AGGREGATION & CLEANUP
        // ========================================

        // ✅ ROLLUP: Keep current running hour buckets warm every 5 minutes (prevents slow Per PC fallback scans)
        $schedule->command('gps:rollup --current')
            ->everyFiveMinutes()
            ->withoutOverlapping(4)
            ->runInBackground()
            ->description('Rollup current running hour GPS stats & speed buckets');

        // ✅ ROLLUP: Aggregate GPS tracks into hourly summary (every hour at minute 05)
        $schedule->command('gps:rollup')
            ->hourlyAt(5)
            ->withoutOverlapping(15)
            ->runInBackground()
            ->description('Rollup GPS tracks into hourly summary table');

        // (gps:archive command has been replaced by vss:clean-old-gps-data)

        // ========================================
        // 💾 MYSQL BACKUP (EVERY 2 WEEKS TO HDD)
        // ========================================

        // ✅ BACKUP: Dump MySQL database to /data/backups every 2 weeks (Monday 02:00 AM)
        $schedule->command('vss:backup-mysql')
            ->cron('0 2 1,15 * *') // Run on 1st and 15th of every month at 02:00 AM
            ->withoutOverlapping(120)
            ->runInBackground()
            ->description('Backup MySQL database to /data/backups (HDD) every 2 weeks');

        // ✅ AUTO-PRUNE: Delete heavy gps_tracks_raw older than 60 days (2 months)
        $schedule->command('vss:clean-old-gps-data --days=60')
            ->dailyAt('01:15')
            ->withoutOverlapping(120)
            ->runInBackground()
            ->description('Delete heavy raw GPS tracks to prevent SSD exhaustion');

        // ✅ AUTO-FREE RAM: Flush Linux Page Cache & release PHP memory daily at 03:00 AM
        $schedule->command('vss:free-memory')
            ->dailyAt('03:00')
            ->withoutOverlapping(30)
            ->runInBackground()
            ->description('Auto-free system RAM, flush Linux Page Cache, and cycle PHP workers');

        // Process GPS tracks every 3 minutes (dispatch to queue)
        // [DISABLED] Sama, ini sudah tidak perlu lagi karena WebSocket memproses secara instan.
        /*
        $schedule->call(function () {
            \App\Jobs\ProcessGpsTrackJob::dispatch();
        })
            ->name('process-gps-track-job')
            ->everyThreeMinutes()
            ->withoutOverlapping(5)
            ->description('Process GPS tracks (raw to display)');
        */

        // ========================================
        // 🗑️ DATABASE CLEANUP (AUTO-MAINTENANCE)
        // ========================================
        
        // Cleanup old raw data - Schedule berdasarkan setting di database
        // Setting bisa diubah di System Control Center
        // Default: Monthly pada tanggal 1 jam 02:00 AM
        // [DISABLED] Per permintaan, raw data tidak boleh dihapus karena digunakan untuk UI Speed Monitoring.
        // $schedule->call(function () {
        //     try {
        //         if (!DB::getSchemaBuilder()->hasTable('system_settings')) {
        //             return; 
        //         }
        //         if (\App\Models\SystemSetting::isCleanupEnabled()) {
        //             \App\Jobs\CleanupOldRawDataJob::dispatch();
        //         }
        //     } catch (\Exception $e) {
        //         \Log::error('Cleanup scheduler error: ' . $e->getMessage());
        //     }
        // })->cron($this->getCleanupCron())->description('Cleanup old raw data (based on system settings)');

        // ========================================
        // ⚙️ AUTO QUEUE WORKER (FAILSAFE)
        // ========================================
        
        // This ensures the queue worker is always running and clears jobs automatically
        // even if the user forgets to start the queue worker manually.
        $schedule->command('queue:work --stop-when-empty')
            ->everyMinute()
            ->withoutOverlapping()
            ->description('Auto-run queue worker to prevent stuck background jobs');

        // ========================================
        // 🗄️ HISTORICAL BACKFILL (MANUAL/OPTIONAL)
        // ========================================
        
        // ℹ️ For historical data backfill, run manually:
        // php artisan howen:pull-alarms-date-range --from=2026-05-01 --to=2026-06-05 --parallel --concurrency=5 --wait
        //
        // Or uncomment below to run daily at 1:00 AM (pulls last 7 days):
        // $schedule->command('howen:pull-alarms-date-range', [
        //     '--from' => now()->subDays(7)->format('Y-m-d'),
        //     '--to' => now()->format('Y-m-d'),
        //     '--pages' => 20,
        //     '--parallel',
        //     '--concurrency' => 3,
        // ])
        //     ->dailyAt('01:00')
        //     ->withoutOverlapping()
        //     ->description('Backfill alarm data (last 7 days)');

        // ========================================
        // 🔥 CACHE WARM-UP (PERFORMANCE)
        // ========================================

        // Pre-warm dashboard caches every hour so users never hit cold cache.
        // This prevents the 100-second first-load delay on Speed/Idle/Dashboard.
        $schedule->command('cache:warm-dashboard')
            ->hourly()
            ->withoutOverlapping()
            ->description('Pre-warm dashboard & speed per-day caches');

        // ========================================
        // 🔄 AUTO DATA PULL (TEMPORARILY DISABLED)
        // ========================================

        // ⚠️ DISABLED: Conflicting with manual data pull
        // Uncomment to re-enable alternating Idle & GPS auto-pull
        
        // Run auto pull every minute (command will check if 30 min passed)
        // $schedule->command('auto-pull:run')
        //     ->everyMinute()
        //     ->withoutOverlapping()
        //     ->description('Auto pull data alternately (Idle & GPS every 30 min)');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }

    /**
     * Get cleanup cron expression based on schedule setting
     */
    private function getCleanupCron(): string
    {
        try {
            // Check jika tabel system_settings ada
            if (!DB::getSchemaBuilder()->hasTable('system_settings')) {
                return '0 2 1 * *'; // Default: monthly
            }

            $schedule = \App\Models\SystemSetting::get('cleanup_schedule', 'monthly');
            
            return match($schedule) {
                'daily' => '0 2 * * *',           // Every day at 02:00
                'weekly' => '0 2 * * 0',          // Every Sunday at 02:00
                'monthly' => '0 2 1 * *',         // 1st of month at 02:00
                default => '0 2 1 * *',           // Default: monthly
            };
        } catch (\Exception $e) {
            return '0 2 1 * *'; // Default: monthly jika error
        }
    }
}
