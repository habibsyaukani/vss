<?php

namespace App\Jobs;

use App\Services\FleetTrackingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessFleetRitasiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(
        public string $date,
        public int $shiftNumber,
        public bool $force = false
    ) {}

    public function handle(FleetTrackingService $trackingService): void
    {
        $trackingService->processShiftRitasi($this->date, $this->shiftNumber, $this->force);
    }
}
