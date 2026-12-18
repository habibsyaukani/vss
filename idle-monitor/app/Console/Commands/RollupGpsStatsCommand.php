<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GpsTrackRaw;
use App\Models\GpsHourlyStat;
use App\Models\GpsHourlySpeedBucket;
use App\Services\FleetSpeedPerformanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RollupGpsStatsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gps:rollup {--date= : The date to rollup (YYYY-MM-DD)} {--hour= : The specific hour (0-23)} {--days= : Backfill last N days including today} {--current : Aggregate current running hour immediately}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Aggregate GPS tracks into hourly summary tables';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $daysOpt = (int) ($this->option('days') ?? 0);
        if ($daysOpt > 0) {
            $now = Carbon::now();
            $todayStr = $now->format('Y-m-d');
            for ($d = $daysOpt - 1; $d >= 0; $d--) {
                $dateStr = $now->copy()->subDays($d)->format('Y-m-d');
                $maxHour = ($dateStr === $todayStr) ? $now->hour : 23;
                $this->info("Starting GPS rollup for $dateStr (Hours: 0 - $maxHour)");
                for ($h = 0; $h <= $maxHour; $h++) {
                    $this->processHour($dateStr, $h);
                }
            }
            $this->info("GPS multi-day rollup completed.");
            return Command::SUCCESS;
        }

        if ($this->option('current')) {
            $now = Carbon::now();
            $dateStr = $now->format('Y-m-d');
            $curHour = (int) $now->hour;
            $this->info("Starting live GPS rollup for $dateStr (Hour: $curHour)");
            $this->processHour($dateStr, $curHour);
            app(FleetSpeedPerformanceService::class)->invalidateCache();
            $this->info("Live GPS rollup completed.");
            return Command::SUCCESS;
        }

        // Default to processing the previous hour if no arguments are provided
        $targetDate = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::now();
        
        if ($this->option('hour') !== null) {
            $startHour = (int)$this->option('hour');
            $endHour = $startHour;
        } else if ($this->option('date')) {
            // If date is provided but no hour, process up to current hour (if today) or full day
            $startHour = 0;
            $endHour = ($targetDate->format('Y-m-d') === Carbon::now()->format('Y-m-d'))
                ? Carbon::now()->hour
                : 23;
        } else {
            // Default: process the previous hour
            $targetDate->subHour();
            $startHour = $targetDate->hour;
            $endHour = $startHour;
        }

        $dateStr = $targetDate->format('Y-m-d');
        
        $this->info("Starting GPS rollup for $dateStr (Hours: $startHour - $endHour)");

        for ($h = $startHour; $h <= $endHour; $h++) {
            $this->processHour($dateStr, $h);
        }

        $this->info("GPS rollup completed.");
        return Command::SUCCESS;
    }

    private function processHour($dateStr, $hour)
    {
        $startTime = Carbon::parse("$dateStr $hour:00:00")->format('Y-m-d H:i:s');
        $endTime = Carbon::parse("$dateStr $hour:59:59")->format('Y-m-d H:i:s');
        
        $this->line("Processing $startTime to $endTime...");

        // Get aggregated data directly from the DB using time index
        $stats = GpsTrackRaw::from(DB::raw('gps_tracks_raw FORCE INDEX (gps_tracks_raw_gps_time_index)'))
            ->select(
                'device_id',
                'device_name',
                DB::raw('MAX(COALESCE(speed_decimal, speed)) as max_speed'),
                DB::raw('SUM(COALESCE(speed_decimal, speed)) as sum_speed'),
                DB::raw('COUNT(*) as total_records')
            )
            ->where('gps_time', '>=', $startTime)
            ->where('gps_time', '<=', $endTime)
            ->where('speed', '>', 0)
            ->groupBy('device_id', 'device_name')
            ->get();

        if ($stats->isEmpty()) {
            Cache::put("gps_rollup_checked_{$dateStr}_{$hour}", true, 600);
            $this->line("No data found for this hour.");
            return;
        }

        // Upsert into gps_hourly_stats
        $upsertData = [];
        $now = now();
        foreach ($stats as $stat) {
            $upsertData[] = [
                'device_id' => $stat->device_id,
                'device_name' => $stat->device_name,
                'record_date' => $dateStr,
                'record_hour' => $hour,
                'max_speed' => $stat->max_speed,
                'sum_speed' => $stat->sum_speed,
                'total_records' => $stat->total_records,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Upsert using the unique constraint (device_id, record_date, record_hour)
        foreach (array_chunk($upsertData, 500) as $chunk) {
            GpsHourlyStat::upsert(
                $chunk,
                ['device_id', 'record_date', 'record_hour'],
                ['device_name', 'max_speed', 'sum_speed', 'total_records', 'updated_at']
            );
        }

        // Also rollup speed buckets (0..15) for fast Filter km/h queries
        if (Schema::hasTable('gps_hourly_speed_buckets')) {
            $bucketStats = GpsTrackRaw::from(DB::raw('gps_tracks_raw FORCE INDEX (gps_tracks_raw_gps_time_index)'))
                ->select(
                    'device_id',
                    DB::raw('LEAST(FLOOR(COALESCE(speed_decimal, speed)), 15) as speed_bucket'),
                    DB::raw('MAX(COALESCE(speed_decimal, speed)) as max_speed'),
                    DB::raw('SUM(COALESCE(speed_decimal, speed)) as sum_speed'),
                    DB::raw('COUNT(*) as total_records')
                )
                ->where('gps_time', '>=', $startTime)
                ->where('gps_time', '<=', $endTime)
                ->where('speed', '>', 0)
                ->groupBy('device_id', DB::raw('LEAST(FLOOR(COALESCE(speed_decimal, speed)), 15)'))
                ->get();

            $bucketUpsert = [];
            foreach ($bucketStats as $b) {
                $bucketUpsert[] = [
                    'device_id'     => $b->device_id,
                    'record_date'   => $dateStr,
                    'record_hour'   => $hour,
                    'speed_bucket'  => (int) $b->speed_bucket,
                    'max_speed'     => $b->max_speed,
                    'sum_speed'     => $b->sum_speed,
                    'total_records' => $b->total_records,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }

            foreach (array_chunk($bucketUpsert, 500) as $chunk) {
                GpsHourlySpeedBucket::upsert(
                    $chunk,
                    ['device_id', 'record_date', 'record_hour', 'speed_bucket'],
                    ['max_speed', 'sum_speed', 'total_records', 'updated_at']
                );
            }
        }

        Cache::put("gps_rollup_checked_{$dateStr}_{$hour}", true, 600);
        $this->info("Inserted/Updated " . count($upsertData) . " device records for hour $hour.");
    }
}
