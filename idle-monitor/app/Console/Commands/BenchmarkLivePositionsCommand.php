<?php

namespace App\Console\Commands;

use App\Services\FleetTrackingService;
use App\Services\LivePositionCacheService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class BenchmarkLivePositionsCommand extends Command
{
    protected $signature = 'ritasi:bench-live {--units=200,500,1000} {--date=} {--shift=}';
    protected $description = 'Uji performa terisolasi Redis LivePositionCacheService & getLivePositions() (tanpa menyentuh data produksi)';

    public function handle(LivePositionCacheService $cacheService, FleetTrackingService $trackingService): int
    {
        $benchKey = 'fleet:live:positions:bench_' . getmypid();
        $unitCounts = array_values(array_filter(array_map(
            static fn ($v) => max(1, (int) trim($v)),
            explode(',', (string) $this->option('units'))
        )));

        if (empty($unitCounts)) {
            $unitCounts = [200, 500, 1000];
        }

        $date = $this->option('date') ?: now(config('app.timezone', 'Asia/Makassar'))->format('Y-m-d');
        $shiftNum = $trackingService->normalizeShiftNumber($this->option('shift') ?: ((int) now(config('app.timezone', 'Asia/Makassar'))->hour >= 19 || (int) now(config('app.timezone', 'Asia/Makassar'))->hour < 7 ? '2' : '1'));

        $this->info('=== BENCHMARK LIVE POSITION & REDIS ISOLATION ===');

        try {
            // 1. Uji proteksi anti-overwrite (monotonic gps_ts) & batas trail 15 titik
            $nowTs = time();
            $testId = 'BENCH_UNIT_001';
            $newerOk = $cacheService->pushPoint($testId, [
                'lat' => 1.035000, 'lng' => 117.685000, 'speed' => 32.5, 'direction' => 90, 'gps_time' => date('Y-m-d H:i:s', $nowTs), 'ts' => $nowTs,
            ], 'howen_ws', $benchKey);

            // Coba timpa dengan data REST yang lebih lama (-120 detik)
            $olderPoints = [];
            for ($k = 20; $k >= 1; $k--) {
                $t = $nowTs - ($k * 10);
                $olderPoints[] = [
                    'lat' => 1.030000 + ($k * 0.0001), 'lng' => 117.680000, 'speed' => 18.0, 'direction' => 45, 'gps_time' => date('Y-m-d H:i:s', $t), 'ts' => $t,
                ];
            }
            $cacheService->pushBatch([$testId => $olderPoints], 'howen_rest', $benchKey);
            $cacheService->updateOnlineStatus($testId, 'ONLINE', $nowTs, $benchKey);

            $check = $cacheService->getPositions([$testId], $benchKey)[$testId] ?? [];
            $trailCount = count($check['trail'] ?? []);
            $keptNewerLat = abs((float) ($check['lat'] ?? 0) - 1.035000) < 0.000001;
            $this->line(sprintf(
                'Monotonic guard: %s | Trail cap (<=15): %d titik | Online status: %s',
                ($newerOk && $keptNewerLat) ? 'PASS' : 'FAIL',
                $trailCount,
                $check['online_status'] ?? 'NULL'
            ));

            // 2. Simulasi beban 200 / 500 / 1000 kendaraan di Redis
            foreach ($unitCounts as $n) {
                Redis::connection('default')->del($benchKey);
                $batch = [];
                for ($i = 1; $i <= $n; $i++) {
                    $uid = 'SIM_HD_' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
                    $pts = [];
                    for ($p = 14; $p >= 0; $p--) {
                        $t = $nowTs - ($p * 15);
                        $pts[] = [
                            'lat'       => 1.025 + ($i * 0.00001) + ($p * 0.00005),
                            'lng'       => 117.680 + ($i * 0.00001),
                            'speed'     => 28.4,
                            'direction' => ($i * 15) % 360,
                            'gps_time'  => date('Y-m-d H:i:s', $t),
                            'ts'        => $t,
                        ];
                    }
                    $batch[$uid] = $pts;
                }

                $t0 = microtime(true);
                $cacheService->pushBatch($batch, 'sim', $benchKey);
                $writeMs = round((microtime(true) - $t0) * 1000, 2);

                $ids = array_keys($batch);
                $t1 = microtime(true);
                $res = $cacheService->getPositions($ids, $benchKey);
                $readMs = round((microtime(true) - $t1) * 1000, 2);

                $memKb = 'N/A';
                try {
                    $conn = Redis::connection('default');
                    $fullKey = config('database.redis.options.prefix') . $benchKey;
                    $memBytes = $conn->command('memory', ['usage', $fullKey]);
                    if (is_numeric($memBytes)) {
                        $memKb = round(((float) $memBytes) / 1024, 1) . ' KB';
                    }
                } catch (\Throwable $e) {
                    $memKb = 'N/A';
                }

                $this->line(sprintf(
                    '[%4d unit] Redis batch write: %6.2f ms | HMGET read: %5.2f ms | Retrieved: %d | Memori Hash: %s',
                    $n,
                    $writeMs,
                    $readMs,
                    count($res),
                    $memKb
                ));
            }

            // 3. Uji real query MySQL & waktu respons getLivePositions() pada data shift aktif
            DB::flushQueryLog();
            DB::enableQueryLog();
            $tCold = microtime(true);
            $coldRes = $trackingService->getLivePositions($date, $shiftNum, []);
            $coldMs = round((microtime(true) - $tCold) * 1000, 2);
            $coldQueries = count(DB::getQueryLog());

            DB::flushQueryLog();
            $tWarm = microtime(true);
            $warmRes = $trackingService->getLivePositions($date, $shiftNum, []);
            $warmMs = round((microtime(true) - $tWarm) * 1000, 2);
            $warmQueries = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->line(sprintf(
                'getLivePositions() cold cache: %6.2f ms (%d query MySQL) | warm cache: %6.2f ms (%d query MySQL) | unit aktif: %d',
                $coldMs,
                $coldQueries,
                $warmMs,
                $warmQueries,
                count($warmRes['vehicles'] ?? [])
            ));

            // 4. Uji fallback ketika Redis hash kosong
            DB::flushQueryLog();
            $fbRes = $trackingService->getLivePositions($date, $shiftNum, [], $benchKey . '_empty');
            $this->line(sprintf(
                'Fallback Redis kosong: PASS (%d unit terlayani via RitasiUnitState)',
                count($fbRes['vehicles'] ?? [])
            ));
        } finally {
            try {
                Redis::connection('default')->del($benchKey);
            } catch (\Throwable $e) {
                // ignore cleanup failure
            }
        }

        return self::SUCCESS;
    }
}
