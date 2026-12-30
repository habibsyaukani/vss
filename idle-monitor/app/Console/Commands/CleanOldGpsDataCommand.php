<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CleanOldGpsDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vss:clean-old-gps-data {--days=14 : Number of days to keep data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean old raw GPS data, raw alarms, logs, and G-FAST source tables to prevent disk exhaustion.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');

        if ($days < 3) {
            $this->error('Cannot delete data newer than 3 days for safety reasons.');
            return 1;
        }

        $cutoffDate = now()->subDays($days)->startOfDay();
        $cutoffTs = $cutoffDate->timestamp;
        $importLogCutoff = now()->subDays(min(14, $days))->startOfDay();

        $this->info("Starting cleanup for data older than {$cutoffDate->toDateTimeString()} ({$days} days)...");

        $deletedTracks = $this->deleteInChunks(
            'gps_tracks_raw',
            fn () => DB::table('gps_tracks_raw')->where('gps_time', '<', $cutoffDate)->limit(5000)->delete(),
            500000
        );

        $deletedAlarmRaw = $this->deleteInChunks(
            'alarm_raw',
            fn () => DB::table('alarm_raw')->where('start_time', '<', $cutoffDate)->limit(5000)->delete(),
            400000
        );

        $deletedAlarms = Schema::hasTable('alarm_events')
            ? $this->deleteInChunks(
                'alarm_events',
                fn () => DB::table('alarm_events')->where('t', '<', $cutoffTs)->limit(5000)->delete(),
                300000
            )
            : 0;

        $deletedGeofences = Schema::hasTable('geofence_logs')
            ? $this->deleteInChunks(
                'geofence_logs',
                fn () => DB::table('geofence_logs')->whereRaw('COALESCE(enter_t, exit_t) < ?', [$cutoffTs])->limit(5000)->delete(),
                300000
            )
            : 0;

        $deletedImportLogs = Schema::hasTable('import_logs')
            ? $this->deleteInChunks(
                'import_logs',
                fn () => DB::table('import_logs')->where('created_at', '<', $importLogCutoff)->limit(5000)->delete(),
                200000
            )
            : 0;

        // Cegah file log tunggal membengkak > 50 MB
        $trimmedLogs = $this->trimOversizedLogs(50 * 1024 * 1024);

        $this->info("Cleanup selesai: gps_tracks_raw={$deletedTracks}, alarm_raw={$deletedAlarmRaw}, alarm_events={$deletedAlarms}, geofence_logs={$deletedGeofences}, import_logs={$deletedImportLogs}, trimmed_logs={$trimmedLogs}");

        Log::info('vss:clean-old-gps-data completed.', [
            'cutoff_date'            => $cutoffDate->toDateTimeString(),
            'deleted_gps_tracks_raw' => $deletedTracks,
            'deleted_alarm_raw'      => $deletedAlarmRaw,
            'deleted_alarm_events'   => $deletedAlarms,
            'deleted_geofence_logs'  => $deletedGeofences,
            'deleted_import_logs'    => $deletedImportLogs,
            'trimmed_log_files'      => $trimmedLogs,
        ]);

        return 0;
    }

    private function deleteInChunks(string $table, callable $deleteBatch, int $sleepUs): int
    {
        if (!Schema::hasTable($table)) {
            return 0;
        }

        $total = 0;
        do {
            $deleted = (int) $deleteBatch();
            $total += $deleted;
            if ($deleted > 0) {
                usleep($sleepUs);
            }
        } while ($deleted > 0);

        return $total;
    }

    private function trimOversizedLogs(int $maxBytes): int
    {
        $trimmed = 0;
        $targets = [
            storage_path('logs/laravel.log'),
            storage_path('logs/system-monitor.log'),
        ];

        foreach ($targets as $path) {
            if (is_file($path) && @filesize($path) > $maxBytes) {
                @file_put_contents($path, '');
                $trimmed++;
            }
        }

        return $trimmed;
    }
}
