<?php

namespace App\Console\Commands;

use App\Services\FleetTrackingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessFleetRitasiCommand extends Command
{
    protected $signature = 'ritasi:process {--date= : Tanggal shift (YYYY-MM-DD)} {--shift= : Shift 1 atau 2 (default otomatis mengikuti jam WITA)} {--force : Hitung ulang dari awal shift}';

    protected $description = 'Proses perhitungan ritasi per unit Hauler dan klaster real-time dari data GPS tanpa menunggu Settingan Fleet';

    public function handle(FleetTrackingService $trackingService): int
    {
        $tz = config('app.timezone', 'Asia/Makassar');
        $now = Carbon::now($tz);
        $force = (bool) $this->option('force');

        $targets = [];

        if ($this->option('date')) {
            $date = Carbon::parse((string) $this->option('date'), $tz)->format('Y-m-d');
            if ($this->option('shift')) {
                $targets[] = [
                    'date'  => $date,
                    'shift' => $trackingService->normalizeShiftNumber($this->option('shift')),
                ];
            } else {
                $targets[] = ['date' => $date, 'shift' => 1];
                $targets[] = ['date' => $date, 'shift' => 2];
            }
        } else {
            $hour = (int) $now->hour;
            if ($hour >= 19) {
                $targets[] = ['date' => $now->format('Y-m-d'), 'shift' => 2];
            } elseif ($hour < 7) {
                $targets[] = ['date' => $now->copy()->subDay()->format('Y-m-d'), 'shift' => 2];
            } else {
                if ($hour === 7 && (int) $now->minute <= 15) {
                    $targets[] = ['date' => $now->copy()->subDay()->format('Y-m-d'), 'shift' => 2];
                }
                $targets[] = ['date' => $now->format('Y-m-d'), 'shift' => 1];
            }
        }

        foreach ($targets as $t) {
            $res = $trackingService->processShiftRitasi($t['date'], $t['shift'], $force);
            $this->info(sprintf(
                '[ritasi:process] %s Shift %d => units: %d, trips saved: %d%s',
                $t['date'],
                $t['shift'],
                $res['processed_units'] ?? 0,
                $res['saved_trips'] ?? 0,
                !empty($res['skipped_locked']) ? ' (skipped lock)' : ''
            ));
        }

        return Command::SUCCESS;
    }
}
