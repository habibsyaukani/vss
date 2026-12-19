<?php

namespace App\Services;

use App\Jobs\ProcessFleetRitasiJob;
use App\Models\Device;
use App\Models\FleetLoadingCluster;
use App\Models\FleetSetting;
use App\Models\FleetSettingUnit;
use App\Models\MinePlanLayer;
use App\Models\RitasiTrip;
use App\Models\RitasiUnitState;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FleetTrackingService
{
    public const CACHE_VERSION_KEY = 'fleet_tracking_cache_version';

    public const MAP_BOUNDS = [
        [1.012388, 117.671560],
        [1.064203, 117.707667],
    ];

    public const UTARA_MAP_BOUNDS = [
        [1.064500, 117.671560],
        [1.116000, 117.715000],
    ];

    public const MAP_CENTER = [1.038295, 117.689613];

    public const DISPOSAL_ZONES = [
        'WD-A' => ['label' => 'WD-A (Selatan)', 'lat' => 1.020470, 'lng' => 117.689498, 'radius_m' => 150],
        'WD-B' => ['label' => 'WD-B (Tengah)',  'lat' => 1.038248, 'lng' => 117.700824, 'radius_m' => 150],
        'WD-C' => ['label' => 'WD-C (Utara)',   'lat' => 1.052500, 'lng' => 117.699051, 'radius_m' => 150],
    ];

    public const FRONT_ZONES = [
        'F2'          => ['lat' => 1.051298, 'lng' => 117.678805, 'default_disposal' => 'WD-C'],
        'F1'          => ['lat' => 1.046786, 'lng' => 117.678982, 'default_disposal' => 'WD-C'],
        'E1 SUMP'     => ['lat' => 1.037717, 'lng' => 117.679246, 'default_disposal' => 'WD-B'],
        'C2'          => ['lat' => 1.024136, 'lng' => 117.680442, 'default_disposal' => 'WD-A'],
        'LOW WALL C2' => ['lat' => 1.026235, 'lng' => 117.683106, 'default_disposal' => 'WD-A'],
        'C1'          => ['lat' => 1.019624, 'lng' => 117.679997, 'default_disposal' => 'WD-A'],
        'S BOBOHO'    => ['lat' => 1.032712, 'lng' => 117.685328, 'default_disposal' => 'WD-B'],
        'JL JOS'      => ['lat' => 1.040083, 'lng' => 117.687105, 'default_disposal' => 'WD-B'],
        'LOWALL'      => ['lat' => 1.025565, 'lng' => 117.682662, 'default_disposal' => 'WD-A'],
        '3 RODA'      => ['lat' => 1.044773, 'lng' => 117.691546, 'default_disposal' => 'WD-C'],
    ];

    public const LOADING_RADIUS_M = 75;
    public const DISPOSAL_RADIUS_M = 150;
    public const HAULING_MIN_DIST_M = 300;
    public const LOADING_MIN_SECONDS = 60;
    public const DUMPING_MIN_SECONDS = 45;
    public const LOADING_MAX_SPEED_KMH = 3.0;
    public const DUMPING_MAX_SPEED_KMH = 2.0;
    public const ROAD_WINDING_FACTOR = 1.28;

    private FleetSpeedPerformanceService $fleetSpeedService;
    private LivePositionCacheService $livePositionCache;

    public function __construct(
        FleetSpeedPerformanceService $fleetSpeedService,
        ?LivePositionCacheService $livePositionCache = null
    ) {
        $this->fleetSpeedService = $fleetSpeedService;
        $this->livePositionCache = $livePositionCache ?? app(LivePositionCacheService::class);
    }

    public function normalizeShiftNumber(string|int|null $shift): int
    {
        $val = strtolower(trim((string) $shift));
        if (in_array($val, ['2', 'shift2', 'op_malam', 'op_dini_hari'], true)) {
            return 2;
        }
        return 1;
    }

    public function shiftString(int $shiftNumber): string
    {
        return $shiftNumber === 2 ? 'shift2' : 'shift1';
    }

    public function shiftBounds(string $date, int $shiftNumber): array
    {
        $tz = config('app.timezone', 'Asia/Makassar');
        $base = Carbon::parse($date, $tz)->startOfDay();

        if ($shiftNumber === 2) {
            $start = $base->copy()->setTime(19, 0, 0);
            $end = $base->copy()->addDay()->setTime(6, 59, 59);
            $label = 'Shift 2 (19:00 - 07:00 WITA)';
            $hours = [19, 20, 21, 22, 23, 0, 1, 2, 3, 4, 5, 6];
        } else {
            $start = $base->copy()->setTime(7, 0, 0);
            $end = $base->copy()->setTime(18, 59, 59);
            $label = 'Shift 1 (07:00 - 19:00 WITA)';
            $hours = range(7, 18);
        }

        return [
            'date'         => $base->format('Y-m-d'),
            'shift_number' => $shiftNumber,
            'shift'        => $this->shiftString($shiftNumber),
            'label'        => $label,
            'start'        => $start,
            'end'          => $end,
            'hours'        => $hours,
        ];
    }

    public static function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return $earthRadius * $c;
    }

    public static function resolveVesselBcm(?string $unitCode): int
    {
        $text = strtoupper(trim((string) $unitCode));
        if ($text === '') {
            return 42;
        }

        if (preg_match('/(\d{3,5})(?!.*\d)/', $text, $m)) {
            $num = (int) $m[1];
            if ($num >= 7300) {
                return 32;
            }
            if ($num >= 1000 && $num <= 1999) {
                return 60;
            }
        }

        return 42;
    }

    public static function extractDisplayUnitCode(?string $raw): string
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return '-';
        }
        $clean = trim(str_ireplace(['GPE-HD-', 'GPE-DT-', 'GPE-OHT-', 'GPE HD ', 'GPE DT '], '', $text));
        return $clean !== '' ? $clean : $text;
    }

    public function resolveFrontReference(?string $posisi): ?array
    {
        $norm = preg_replace('/\s+/', ' ', strtoupper(trim((string) $posisi)));
        if ($norm === '') {
            return null;
        }

        if (isset(self::FRONT_ZONES[$norm])) {
            return array_merge(['name' => $norm], self::FRONT_ZONES[$norm]);
        }

        foreach (self::FRONT_ZONES as $key => $zone) {
            $kNorm = str_replace(' ', '', $key);
            $vNorm = str_replace(' ', '', $norm);
            if ($kNorm === $vNorm || str_contains($norm, $key) || str_contains($key, $norm)) {
                return array_merge(['name' => $key], $zone);
            }
        }

        return null;
    }

    public function nearestFrontZoneName(float $lat, float $lng, float $maxMeters = 500.0): string
    {
        $bestName = null;
        $bestDist = $maxMeters;
        foreach (self::FRONT_ZONES as $name => $zone) {
            $dist = self::haversineMeters($lat, $lng, $zone['lat'], $zone['lng']);
            if ($dist <= $bestDist) {
                $bestDist = $dist;
                $bestName = $name;
            }
        }

        return $bestName ?? 'FRONT LOADING';
    }

    public function nearestDisposalZone(float $lat, float $lng): array
    {
        $bestName = 'WD-A';
        $bestZone = self::DISPOSAL_ZONES['WD-A'];
        $bestMeters = PHP_FLOAT_MAX;

        foreach (self::DISPOSAL_ZONES as $name => $zone) {
            $dist = self::haversineMeters($lat, $lng, $zone['lat'], $zone['lng']);
            if ($dist < $bestMeters) {
                $bestMeters = $dist;
                $bestName = $name;
                $bestZone = $zone;
            }
        }

        $straightKm = $bestMeters / 1000.0;

        return [
            'name'        => $bestName,
            'label'       => $bestZone['label'],
            'lat'         => $bestZone['lat'],
            'lng'         => $bestZone['lng'],
            'distance_m'  => $bestMeters,
            'straight_km' => round($straightKm, 2),
            'dist_km'     => round($straightKm * self::ROAD_WINDING_FACTOR, 2),
        ];
    }

    public function isInsideDisposalZone(float $lat, float $lng, float $toleranceM = 180.0): ?string
    {
        $nearest = $this->nearestDisposalZone($lat, $lng);
        return $nearest['distance_m'] <= $toleranceM ? $nearest['name'] : null;
    }

    public function invalidateCache(): void
    {
        $nextVersion = ((int) Cache::get(self::CACHE_VERSION_KEY, 1)) + 1;
        Cache::forever(self::CACHE_VERSION_KEY, $nextVersion);
    }

    /**
     * Trigger sinkronisasi GPS ke ritasi secara non-blocking di queue worker.
     * HTTP request UI tidak pernah menunggu query ke gps_tracks_raw.
     */
    public function dispatchBackgroundSyncIfNeeded(string $date, int $shiftNumber): bool
    {
        $bounds = $this->shiftBounds($date, $shiftNumber);
        $now = Carbon::now(config('app.timezone', 'Asia/Makassar'));
        if ($now->lt($bounds['start'])) {
            return false;
        }

        $isActiveOrRecent = $now->betweenIncluded($bounds['start'], $bounds['end']->copy()->addMinutes(20));
        $hasAnyState = RitasiUnitState::where('shift_date', $bounds['date'])
            ->where('shift_number', $shiftNumber)
            ->exists();

        if (!$isActiveOrRecent && $hasAnyState) {
            return false;
        }

        $throttleKey = "fleet_ritasi_dispatch_{$bounds['date']}_{$shiftNumber}";
        if (Cache::add($throttleKey, 1, 60)) {
            ProcessFleetRitasiJob::dispatch($bounds['date'], $shiftNumber, false);
            return true;
        }

        return !$hasAnyState;
    }

    /**
     * Proses seluruh unit Hauler secara independen (tidak bergantung pada ada/tidaknya Settingan Fleet).
     * Begitu Settingan Fleet di-upload belakangan, ritasi yang sudah terekam otomatis terpetakan.
     */
    public function processShiftRitasi(string $date, int $shiftNumber, bool $force = false): array
    {
        $bounds = $this->shiftBounds($date, $shiftNumber);
        $shiftDate = $bounds['date'];
        $lock = Cache::lock("fleet_ritasi_proc_lock_{$shiftDate}_{$shiftNumber}", 90);

        if (!$lock->get()) {
            return ['processed_units' => 0, 'saved_trips' => 0, 'skipped_locked' => true];
        }

        try {
            $now = Carbon::now(config('app.timezone', 'Asia/Makassar'));
            $queryEnd = $now->lt($bounds['end']) ? $now : $bounds['end'];

            if ($now->lt($bounds['start'])) {
                return ['processed_units' => 0, 'saved_trips' => 0, 'upcoming' => true];
            }

            if ($force) {
                RitasiUnitState::where('shift_date', $shiftDate)
                    ->where('shift_number', $shiftNumber)
                    ->delete();
                RitasiTrip::where('shift_date', $shiftDate)
                    ->where('shift_number', $shiftNumber)
                    ->delete();
            }

            $haulerDevices = $this->getHaulerDevices($shiftDate, $bounds['shift']);
            if (empty($haulerDevices)) {
                return ['processed_units' => 0, 'saved_trips' => 0];
            }

            $existingStates = RitasiUnitState::where('shift_date', $shiftDate)
                ->where('shift_number', $shiftNumber)
                ->get()
                ->keyBy('device_id');

            $processedUnits = 0;
            $savedTripsTotal = 0;
            $defaultStartStr = $bounds['start']->copy()->subMinutes(15)->format('Y-m-d H:i:s');
            $endStr = $queryEnd->format('Y-m-d H:i:s');

            foreach (array_chunk($haulerDevices, 20, true) as $deviceBatch) {
                $lookupToCanonical = [];
                $minBatchTime = null;

                foreach ($deviceBatch as $canonicalId => $dev) {
                    foreach ($dev['lookup_ids'] as $lid) {
                        $lookupToCanonical[$lid] = $canonicalId;
                    }
                    $prevState = $existingStates->get($canonicalId);
                    $unitSince = ($prevState && $prevState->last_gps_at)
                        ? $prevState->last_gps_at->format('Y-m-d H:i:s')
                        : $defaultStartStr;
                    if ($minBatchTime === null || $unitSince < $minBatchTime) {
                        $minBatchTime = $unitSince;
                    }
                }

                if (empty($lookupToCanonical) || $minBatchTime === null || $minBatchTime >= $endStr) {
                    continue;
                }

                $rawRows = DB::table('gps_tracks_raw')
                    ->select(['id', 'device_id', 'latitude', 'longitude', 'speed', 'speed_decimal', 'direction', 'gps_time'])
                    ->whereIn('device_id', array_keys($lookupToCanonical))
                    ->where('gps_time', '>=', $minBatchTime)
                    ->where('gps_time', '<=', $endStr)
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->orderBy('gps_time', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();

                $groupedTracks = [];
                foreach ($rawRows as $row) {
                    $lat = (float) $row->latitude;
                    $lng = (float) $row->longitude;
                    if (abs($lat) < 0.05 || abs($lng) < 50.0) {
                        continue;
                    }

                    $canonicalId = $lookupToCanonical[(string) $row->device_id] ?? (string) $row->device_id;
                    $tsKey = (string) $row->gps_time;

                    // Deduplicate identical gps_time per device preferring latest id
                    $groupedTracks[$canonicalId][$tsKey] = [
                        'lat'       => $lat,
                        'lng'       => $lng,
                        'speed'     => (float) ($row->speed_decimal ?? $row->speed ?? 0),
                        'direction' => (int) ($row->direction ?? 0),
                        'gps_time'  => $tsKey,
                    ];
                }

                $tripsToUpsert = [];
                $statesToUpsert = [];
                $nowDb = Carbon::now(config('app.timezone', 'Asia/Makassar'))->format('Y-m-d H:i:s');

                foreach ($deviceBatch as $canonicalId => $dev) {
                    $pointsMap = $groupedTracks[$canonicalId] ?? [];
                    $prevModel = $existingStates->get($canonicalId);
                    $lastProcessedTime = $prevModel && $prevModel->last_gps_at
                        ? $prevModel->last_gps_at->format('Y-m-d H:i:s')
                        : null;

                    $points = [];
                    foreach ($pointsMap as $tsKey => $pt) {
                        if ($lastProcessedTime !== null && $tsKey <= $lastProcessedTime) {
                            continue;
                        }
                        $points[] = $pt;
                    }

                    if (empty($points)) {
                        continue;
                    }

                    $ctx = $this->hydrateStateContext($prevModel);
                    $newTrips = $this->advanceStateMachine(
                        $ctx,
                        $points,
                        $dev,
                        $shiftDate,
                        $shiftNumber,
                        $bounds['start'],
                        $bounds['end']
                    );

                    foreach ($newTrips as $tr) {
                        $tr['created_at'] = $nowDb;
                        $tr['updated_at'] = $nowDb;
                        $tripsToUpsert[] = $tr;
                    }

                    $statesToUpsert[] = [
                        'shift_date'       => $shiftDate,
                        'shift_number'     => $shiftNumber,
                        'device_id'        => $canonicalId,
                        'hd_code'          => $dev['hd_code'],
                        'phase'            => $ctx['phase'],
                        'phase_started_at' => $ctx['phase_started_at'],
                        'last_gps_at'      => $ctx['last_at'],
                        'last_lat'         => $ctx['last_lat'],
                        'last_lng'         => $ctx['last_lng'],
                        'last_speed_kmh'   => round((float) ($ctx['last_speed'] ?? 0), 2),
                        'last_direction'   => (int) ($ctx['last_direction'] ?? 0),
                        'front_name'       => $ctx['front_name'],
                        'loading_lat'      => $ctx['loading_lat'],
                        'loading_lng'      => $ctx['loading_lng'],
                        'disposal_name'    => $ctx['disposal_name'],
                        'disposal_lat'     => $ctx['dumping_lat'],
                        'disposal_lng'     => $ctx['dumping_lng'],
                        'hauling_dist_m'   => round((float) ($ctx['hauling_dist_m'] ?? 0), 2),
                        'state_json'       => json_encode($ctx),
                        'created_at'       => $nowDb,
                        'updated_at'       => $nowDb,
                    ];

                    $processedUnits++;
                }

                foreach (array_chunk($tripsToUpsert, 200) as $tripChunk) {
                    RitasiTrip::upsert(
                        $tripChunk,
                        ['shift_date', 'shift_number', 'device_id', 'trip_key'],
                        [
                            'hd_code', 'front_name', 'disposal_name',
                            'loading_started_at', 'loading_ended_at', 'dumping_started_at', 'dumping_at',
                            'loading_lat', 'loading_lng', 'disposal_lat', 'disposal_lng',
                            'dist_km', 'cycle_time_min', 'avg_speed_kmh', 'vessel_bcm', 'status', 'updated_at',
                        ]
                    );
                    $savedTripsTotal += count($tripChunk);
                }

                foreach (array_chunk($statesToUpsert, 200) as $stateChunk) {
                    RitasiUnitState::upsert(
                        $stateChunk,
                        ['shift_date', 'shift_number', 'device_id'],
                        [
                            'hd_code', 'phase', 'phase_started_at', 'last_gps_at',
                            'last_lat', 'last_lng', 'last_speed_kmh', 'last_direction',
                            'front_name', 'loading_lat', 'loading_lng',
                            'disposal_name', 'disposal_lat', 'disposal_lng',
                            'hauling_dist_m', 'state_json', 'updated_at',
                        ]
                    );
                }
            }

            $this->updateRealTimeClusters($shiftDate, $shiftNumber);
            $this->invalidateCache();

            return [
                'processed_units' => $processedUnits,
                'saved_trips'     => $savedTripsTotal,
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * Sinkronkan klaster EXCA & Disposal secara real-time mengikuti data GPS aktual (tanpa jeda 10 menit).
     */
    public function updateRealTimeClusters(string $shiftDate, int $shiftNumber): void
    {
        $shiftStr = $this->shiftString($shiftNumber);
        $nowDb = Carbon::now(config('app.timezone', 'Asia/Makassar'));
        $clustersToUpsert = [];

        // Seed atau perbarui disposal referensi
        foreach (self::DISPOSAL_ZONES as $wdName => $wd) {
            $clustersToUpsert[] = [
                'shift_date'      => $shiftDate,
                'shift_number'    => $shiftNumber,
                'cluster_key'     => 'DISPOSAL_' . $wdName,
                'cluster_type'    => 'DISPOSAL',
                'mcc_area'        => 'ALL',
                'exca_code'       => null,
                'label_name'      => $wdName,
                'center_lat'      => $wd['lat'],
                'center_lng'      => $wd['lng'],
                'radius_m'        => $wd['radius_m'],
                'target_disposal' => null,
                'dist_km'         => null,
                'sample_count'    => 0,
                'detected_at'     => $nowDb,
                'created_at'      => $nowDb,
                'updated_at'      => $nowDb,
            ];
        }

        $fleets = FleetSetting::with('units')
            ->where('fleet_date', $shiftDate)
            ->where('shift', $shiftStr)
            ->get();

        if ($fleets->isNotEmpty()) {
            $deviceIndex = $this->fleetSpeedService->getDeviceIndex();
            $unitDeviceIds = [];
            $fleetUnitLookup = [];

            foreach ($fleets as $fleet) {
                foreach ($fleet->units as $unit) {
                    $matched = !empty($unit->device_id)
                        ? ($deviceIndex['by_id'][(string) $unit->device_id] ?? null)
                        : $this->fleetSpeedService->matchDevice($unit->hd_code, $deviceIndex);

                    if ($matched) {
                        $cid = (string) $matched['device_id'];
                        $unitDeviceIds[$cid] = $cid;
                        $fleetUnitLookup[$fleet->id][] = $cid;
                    }
                }
            }

            $tripsByDevice = RitasiTrip::where('shift_date', $shiftDate)
                ->where('shift_number', $shiftNumber)
                ->whereIn('device_id', array_values($unitDeviceIds))
                ->get()
                ->groupBy('device_id');

            $statesByDevice = RitasiUnitState::where('shift_date', $shiftDate)
                ->where('shift_number', $shiftNumber)
                ->whereIn('device_id', array_values($unitDeviceIds))
                ->get()
                ->keyBy('device_id');

            $existingClusters = FleetLoadingCluster::where('shift_date', $shiftDate)
                ->where('shift_number', $shiftNumber)
                ->where('cluster_type', 'LOADING')
                ->get()
                ->keyBy('cluster_key');

            foreach ($fleets as $fleet) {
                $area = FleetSetting::normalizeMccArea($fleet->mcc_area) ?? 'UMUM';
                $clusterKey = 'LOADING_' . $area . '_' . strtoupper(trim($fleet->pc_code));
                $refZone = $this->resolveFrontReference($fleet->posisi);
                $latPoints = [];
                $lngPoints = [];

                foreach (($fleetUnitLookup[$fleet->id] ?? []) as $cid) {
                    foreach (($tripsByDevice->get($cid) ?? collect()) as $trip) {
                        if ($trip->loading_lat && $trip->loading_lng) {
                            $latPoints[] = (float) $trip->loading_lat;
                            $lngPoints[] = (float) $trip->loading_lng;
                        }
                    }
                    $st = $statesByDevice->get($cid);
                    if ($st && $st->loading_lat && $st->loading_lng) {
                        $latPoints[] = (float) $st->loading_lat;
                        $lngPoints[] = (float) $st->loading_lng;
                    }
                }

                $sampleCount = count($latPoints);
                $existing = $existingClusters->get($clusterKey);

                if ($sampleCount > 0) {
                    $centroidLat = round(array_sum($latPoints) / $sampleCount, 7);
                    $centroidLng = round(array_sum($lngPoints) / $sampleCount, 7);

                    // Update langsung mengikuti posisi riil terbaru bila belum ada atau bergeser > 50m
                    if ($existing) {
                        $shiftDist = self::haversineMeters(
                            (float) $existing->center_lat,
                            (float) $existing->center_lng,
                            $centroidLat,
                            $centroidLng
                        );
                        if ($shiftDist <= 50.0) {
                            $centroidLat = (float) $existing->center_lat;
                            $centroidLng = (float) $existing->center_lng;
                        }
                    }
                } elseif ($refZone) {
                    $centroidLat = $refZone['lat'];
                    $centroidLng = $refZone['lng'];
                } else {
                    continue;
                }

                $nearestWd = $this->nearestDisposalZone($centroidLat, $centroidLng);

                $clustersToUpsert[] = [
                    'shift_date'      => $shiftDate,
                    'shift_number'    => $shiftNumber,
                    'cluster_key'     => $clusterKey,
                    'cluster_type'    => 'LOADING',
                    'mcc_area'        => $area,
                    'exca_code'       => $fleet->pc_code,
                    'label_name'      => $fleet->posisi ?: ($refZone['name'] ?? $fleet->pc_code),
                    'center_lat'      => $centroidLat,
                    'center_lng'      => $centroidLng,
                    'radius_m'        => self::LOADING_RADIUS_M,
                    'target_disposal' => $nearestWd['name'],
                    'dist_km'         => $nearestWd['dist_km'],
                    'sample_count'    => $sampleCount,
                    'detected_at'     => $nowDb,
                    'created_at'      => $nowDb,
                    'updated_at'      => $nowDb,
                ];
            }
        }

        if (!empty($clustersToUpsert)) {
            FleetLoadingCluster::upsert(
                $clustersToUpsert,
                ['shift_date', 'shift_number', 'cluster_key'],
                [
                    'cluster_type', 'mcc_area', 'exca_code', 'label_name',
                    'center_lat', 'center_lng', 'radius_m', 'target_disposal',
                    'dist_km', 'sample_count', 'detected_at', 'updated_at',
                ]
            );
        }
    }

    /**
     * Ambil seluruh data Dashboard Fleet Tracking secara instan dari tabel terindeks + cache (zero raw GPS scan).
     */
    public function getDashboardData(string $date, int $shiftNumber, array $filters = []): array
    {
        $bounds = $this->shiftBounds($date, $shiftNumber);
        $shiftDate = $bounds['date'];
        $requestedArea = !empty($filters['mcc_area'])
            ? FleetSetting::normalizeMccArea((string) $filters['mcc_area'])
            : null;

        $syncPending = $this->dispatchBackgroundSyncIfNeeded($shiftDate, $shiftNumber);

        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        $areaKey = $requestedArea ? preg_replace('/[^A-Z0-9_]/', '_', $requestedArea) : 'ALL';
        $cacheKey = "fleet_tracking_dash_v1_{$version}_{$shiftDate}_s{$shiftNumber}_{$areaKey}";

        $base = Cache::remember($cacheKey, 20, function () use ($bounds, $requestedArea) {
            return $this->buildBaseDashboardPayload($bounds, $requestedArea);
        });

        $search = trim(strtolower((string) ($filters['search'] ?? '')));
        $posisiFilter = strtoupper(trim((string) ($filters['posisi'] ?? '')));
        $statusFilter = strtoupper(trim((string) ($filters['status'] ?? '')));

        if ($search === '' && $posisiFilter === '' && ($statusFilter === '' || $statusFilter === 'ALL')) {
            $base['meta']['sync_pending'] = $syncPending;
            return $base;
        }

        $filteredFleets = array_values(array_filter($base['computedFleets'], function ($f) use ($search, $posisiFilter, $statusFilter) {
            if ($posisiFilter !== '' && strtoupper((string) ($f['front_name'] ?? '')) !== $posisiFilter) {
                return false;
            }
            if ($statusFilter !== '' && $statusFilter !== 'ALL' && strtoupper((string) ($f['status'] ?? '')) !== $statusFilter) {
                return false;
            }
            if ($search !== '') {
                $haulerText = implode(' ', array_column($f['haulers'] ?? [], 'hd_code'));
                $hay = strtolower(($f['exca_code'] ?? '') . ' ' . ($f['front_name'] ?? '') . ' ' . ($f['status'] ?? '') . ' ' . $haulerText);
                if (!str_contains($hay, $search)) {
                    return false;
                }
            }
            return true;
        }));

        $excaSet = array_flip(array_column($filteredFleets, 'exca_code'));
        $filteredVehicles = array_values(array_filter(
            $base['movingVehicles'],
            fn ($v) => isset($excaSet[$v['exca_code'] ?? ''])
        ));

        $kpi = [
            'total_rit'      => 0,
            'total_bcm'      => 0,
            'avg_cycle_time' => 0,
            'avg_dist_km'    => 0,
            'total_exca'     => count($filteredFleets),
            'rfu_exca'       => 0,
            'bd_exca'        => 0,
            'total_haulers'  => 0,
            'active_haulers' => 0,
        ];
        $cycleWeighted = 0.0;
        $distWeighted = 0.0;

        foreach ($filteredFleets as $f) {
            $rit = (int) ($f['total_rit'] ?? 0);
            $kpi['total_rit'] += $rit;
            $kpi['total_bcm'] += (int) ($f['total_bcm'] ?? 0);
            $kpi['total_haulers'] += (int) ($f['total_haulers'] ?? 0);
            $kpi['active_haulers'] += (int) ($f['active_haulers'] ?? 0);
            if (strtoupper((string) ($f['status'] ?? '')) === 'BD') {
                $kpi['bd_exca']++;
            } else {
                $kpi['rfu_exca']++;
            }
            if ($rit > 0 && $f['avg_cycle_min'] !== null) {
                $cycleWeighted += ((float) $f['avg_cycle_min']) * $rit;
            }
            if ($rit > 0 && $f['avg_dist_km'] !== null) {
                $distWeighted += ((float) $f['avg_dist_km']) * $rit;
            }
        }
        $kpi['avg_cycle_time'] = $kpi['total_rit'] > 0 ? round($cycleWeighted / $kpi['total_rit'], 1) : 0;
        $kpi['avg_dist_km'] = $kpi['total_rit'] > 0 ? round($distWeighted / $kpi['total_rit'], 2) : 0;

        $base['kpi'] = $kpi;
        $base['computedFleets'] = $filteredFleets;
        $base['movingVehicles'] = $filteredVehicles;
        $base['meta']['sync_pending'] = $syncPending;

        return $base;
    }

    private function buildBaseDashboardPayload(array $bounds, ?string $requestedArea): array
    {
        $shiftDate = $bounds['date'];
        $shiftNumber = $bounds['shift_number'];
        $shiftStr = $bounds['shift'];

        $target = $this->fleetSpeedService->resolveManagedShiftTarget($shiftDate, $shiftStr, $requestedArea);
        $fleetQuery = FleetSetting::with('units')
            ->where('fleet_date', $target['date'])
            ->where('shift', $target['shift'])
            ->orderBy('pc_code');

        if ($requestedArea !== null) {
            $fleetQuery->where('mcc_area', $requestedArea);
        }

        $fleets = $fleetQuery->get();
        $hasSettings = $fleets->isNotEmpty();
        $deviceIndex = $this->fleetSpeedService->getDeviceIndex();

        // Kumpulkan semua device_id yang terkait dengan fleet terotorisasi
        $resolvedFleetUnits = [];
        $allDeviceIds = [];
        $deviceToFleetInfo = [];

        foreach ($fleets as $fleet) {
            $normArea = FleetSetting::normalizeMccArea($fleet->mcc_area) ?? 'UMUM';
            foreach ($fleet->units as $unit) {
                $matched = !empty($unit->device_id)
                    ? ($deviceIndex['by_id'][(string) $unit->device_id] ?? null)
                    : $this->fleetSpeedService->matchDevice($unit->hd_code, $deviceIndex);

                $canonicalId = $matched ? (string) $matched['device_id'] : null;
                if ($canonicalId !== null) {
                    $allDeviceIds[$canonicalId] = $canonicalId;
                    $deviceToFleetInfo[$canonicalId] = [
                        'exca_code'  => $fleet->pc_code,
                        'posisi'     => $fleet->posisi ?: 'FRONT',
                        'mcc_area'   => $normArea,
                        'hd_code'    => self::extractDisplayUnitCode($unit->hd_code),
                    ];
                }

                $resolvedFleetUnits[$fleet->id][] = [
                    'hd_code'     => self::extractDisplayUnitCode($unit->hd_code),
                    'raw_hd_code' => $unit->hd_code,
                    'matched'     => (bool) $matched,
                    'device_id'   => $canonicalId,
                    'device_name' => $matched['device_name'] ?? null,
                ];
            }
        }

        $deviceIdList = array_values($allDeviceIds);
        $tripsByDevice = collect();
        $statesByDevice = collect();
        $redisPositions = [];

        if (!empty($deviceIdList)) {
            $tripsByDevice = RitasiTrip::where('shift_date', $shiftDate)
                ->where('shift_number', $shiftNumber)
                ->whereIn('device_id', $deviceIdList)
                ->orderBy('loading_started_at', 'asc')
                ->get()
                ->groupBy('device_id');

            $statesByDevice = RitasiUnitState::where('shift_date', $shiftDate)
                ->where('shift_number', $shiftNumber)
                ->whereIn('device_id', $deviceIdList)
                ->get()
                ->keyBy('device_id');
        }

        $redisPositions = $this->livePositionCache->getPositions($deviceIdList);

        $clusterMap = FleetLoadingCluster::where('shift_date', $shiftDate)
            ->where('shift_number', $shiftNumber)
            ->get()
            ->keyBy('cluster_key');

        $positions = $fleets->pluck('posisi')
            ->map(fn ($p) => trim((string) $p))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $computedFleets = [];
        $odBuckets = [];
        $hourlyBuckets = [];
        foreach ($bounds['hours'] as $h) {
            $hourlyBuckets[$h] = [
                'hour'      => $h,
                'label'     => str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00',
                'rit_count' => 0,
                'bcm'       => 0,
            ];
        }

        $movingVehicles = [];
        $seenVehicles = [];

        $kpi = [
            'total_rit'          => 0,
            'total_bcm'          => 0,
            'cycle_sum'          => 0.0,
            'dist_sum'           => 0.0,
            'total_exca'         => 0,
            'rfu_exca'           => 0,
            'bd_exca'            => 0,
            'total_haulers'      => 0,
            'active_haulers'     => 0,
        ];

        $sortedFleets = $fleets->sort(function ($a, $b) {
            $oa = FleetSetting::mccAreaOrder($a->mcc_area);
            $ob = FleetSetting::mccAreaOrder($b->mcc_area);
            if ($oa !== $ob) {
                return $oa <=> $ob;
            }
            return strnatcasecmp((string) $a->pc_code, (string) $b->pc_code);
        })->values();

        foreach ($sortedFleets as $fleet) {
            $normArea = FleetSetting::normalizeMccArea($fleet->mcc_area) ?? 'UMUM';
            $fleetStatus = strtoupper(trim((string) ($fleet->status ?: 'RFU')));
            $fleetPosisi = trim((string) ($fleet->posisi ?: '-'));

            $units = $resolvedFleetUnits[$fleet->id] ?? [];
            $clusterKey = 'LOADING_' . $normArea . '_' . strtoupper(trim($fleet->pc_code));
            $cluster = $clusterMap->get($clusterKey);
            $refZone = $this->resolveFrontReference($fleetPosisi);

            $centerLat = $cluster ? (float) $cluster->center_lat : ($refZone['lat'] ?? null);
            $centerLng = $cluster ? (float) $cluster->center_lng : ($refZone['lng'] ?? null);
            $isRelocated = false;
            if ($centerLat !== null && $refZone) {
                $isRelocated = self::haversineMeters($centerLat, $centerLng, $refZone['lat'], $refZone['lng']) > 50.0;
            }

            $targetDisposal = $cluster?->target_disposal ?? ($refZone['default_disposal'] ?? null);
            $estDistKm = $cluster?->dist_km ?? ($centerLat !== null ? $this->nearestDisposalZone($centerLat, $centerLng)['dist_km'] : null);

            $fleetRit = 0;
            $fleetBcm = 0;
            $fleetCycleSum = 0.0;
            $fleetDistSum = 0.0;
            $fleetSpeedSum = 0.0;
            $fleetSpeedCount = 0;
            $haulerSummaries = [];
            $activeInFleet = 0;
            $dominantDisposals = [];

            foreach ($units as $u) {
                $cid = $u['device_id'];
                $unitTrips = $cid ? ($tripsByDevice->get($cid) ?? collect()) : collect();
                $sahTrips = $unitTrips->where('status', 'SAH');
                $unitState = $cid ? $statesByDevice->get($cid) : null;

                $uRit = $sahTrips->count();
                $uBcm = (int) $sahTrips->sum('vessel_bcm');

                foreach ($sahTrips as $tr) {
                    $fleetRit++;
                    $fleetBcm += (int) $tr->vessel_bcm;
                    $fleetCycleSum += (float) $tr->cycle_time_min;
                    $fleetDistSum += (float) $tr->dist_km;
                    if ((float) $tr->avg_speed_kmh > 0) {
                        $fleetSpeedSum += (float) $tr->avg_speed_kmh;
                        $fleetSpeedCount++;
                    }

                    $dispName = $tr->disposal_name ?: ($targetDisposal ?: 'WD-A');
                    $dominantDisposals[$dispName] = ($dominantDisposals[$dispName] ?? 0) + 1;

                    // OD Matrix keyed by authorized front_name (from Settingan Fleet) -> Disposal
                    $odOrigin = $fleetPosisi !== '-' ? $fleetPosisi : ($tr->front_name ?: 'FRONT');
                    $odKey = $normArea . '||' . $odOrigin . '||' . $dispName;
                    if (!isset($odBuckets[$odKey])) {
                        $odBuckets[$odKey] = [
                            'mcc_area'       => $normArea,
                            'mcc_area_label' => FleetSetting::mccAreaLabel($normArea),
                            'front_name'     => $odOrigin,
                            'disposal_name'  => $dispName,
                            'rit_count'      => 0,
                            'est_bcm'        => 0,
                            'dist_sum'       => 0.0,
                            'cycle_sum'      => 0.0,
                        ];
                    }
                    $odBuckets[$odKey]['rit_count']++;
                    $odBuckets[$odKey]['est_bcm'] += (int) $tr->vessel_bcm;
                    $odBuckets[$odKey]['dist_sum'] += (float) $tr->dist_km;
                    $odBuckets[$odKey]['cycle_sum'] += (float) $tr->cycle_time_min;

                    // Hourly Stats
                    $tripHour = (int) Carbon::parse($tr->dumping_at)->hour;
                    if (isset($hourlyBuckets[$tripHour])) {
                        $hourlyBuckets[$tripHour]['rit_count']++;
                        $hourlyBuckets[$tripHour]['bcm'] += (int) $tr->vessel_bcm;
                    }
                }

                if ($uRit > 0 || ($unitState && $unitState->last_gps_at)) {
                    $activeInFleet++;
                }

                if ($cid && !isset($seenVehicles[$cid])) {
                    $rp = $redisPositions[$cid] ?? null;
                    $stateTs = ($unitState && $unitState->last_gps_at) ? $unitState->last_gps_at->timestamp : 0;
                    $redisTs = (int) ($rp['gps_ts'] ?? 0);
                    $hasStateCoords = $unitState && $unitState->last_lat && $unitState->last_lng;
                    $hasRedisCoords = is_array($rp) && isset($rp['lat'], $rp['lng']);

                    $useRedis = $hasRedisCoords && ($redisTs >= $stateTs || !$hasStateCoords);
                    if ($useRedis || $hasStateCoords) {
                        $seenVehicles[$cid] = true;
                        $lat = $useRedis ? (float) $rp['lat'] : (float) $unitState->last_lat;
                        $lng = $useRedis ? (float) $rp['lng'] : (float) $unitState->last_lng;
                        $spd = $useRedis ? round((float) ($rp['speed_kmh'] ?? 0), 1) : round((float) $unitState->last_speed_kmh, 1);
                        $dir = $useRedis ? (int) ($rp['direction'] ?? 0) : (int) $unitState->last_direction;
                        $gpsTs = $useRedis ? $redisTs : $stateTs;
                        $gpsTime = $useRedis
                            ? (substr((string) ($rp['gps_time'] ?? ''), 11, 8) ?: '-')
                            : ($unitState->last_gps_at ? $unitState->last_gps_at->format('H:i:s') : '-');

                        $movingVehicles[] = [
                            'device_id'      => $cid,
                            'hd_code'        => $u['hd_code'],
                            'exca_code'      => $fleet->pc_code,
                            'mcc_area'       => $normArea,
                            'mcc_area_label' => FleetSetting::mccAreaLabel($normArea),
                            'front_name'     => $fleetPosisi,
                            'disposal_name'  => $unitState?->disposal_name ?: ($targetDisposal ?? '-'),
                            'phase'          => $unitState?->phase ?: 'IDLE',
                            'lat'            => $lat,
                            'lng'            => $lng,
                            'speed_kmh'      => $spd,
                            'direction'      => $dir,
                            'gps_time'       => $gpsTime,
                            'gps_ts'         => $gpsTs,
                            'rit_count'      => $uRit,
                            'vessel_bcm'     => self::resolveVesselBcm($u['hd_code']),
                            'online_status'  => $rp['online_status'] ?? null,
                            'source'         => $useRedis ? ($rp['source'] ?? 'redis') : 'ritasi_state',
                        ];
                    }
                }

                $haulerSummaries[] = [
                    'hd_code'     => $u['hd_code'],
                    'device_id'   => $cid,
                    'matched'     => $u['matched'],
                    'rit_count'   => $uRit,
                    'bcm'         => $uBcm,
                    'vessel_bcm'  => self::resolveVesselBcm($u['hd_code']),
                    'phase'       => $unitState?->phase ?? 'IDLE',
                    'speed_kmh'   => $unitState ? round((float) $unitState->last_speed_kmh, 1) : null,
                    'last_lat'    => $unitState?->last_lat,
                    'last_lng'    => $unitState?->last_lng,
                    'last_gps_at' => $unitState?->last_gps_at?->format('H:i:s'),
                ];
            }

            if (!empty($dominantDisposals)) {
                arsort($dominantDisposals);
                $targetDisposal = array_key_first($dominantDisposals);
            }

            $avgCycle = $fleetRit > 0 ? round($fleetCycleSum / $fleetRit, 1) : null;
            $avgDist = $fleetRit > 0 ? round($fleetDistSum / $fleetRit, 2) : $estDistKm;
            $avgSpeed = $fleetSpeedCount > 0 ? round($fleetSpeedSum / $fleetSpeedCount, 1) : null;

            $kpi['total_exca']++;
            if ($fleetStatus === 'BD') {
                $kpi['bd_exca']++;
            } else {
                $kpi['rfu_exca']++;
            }
            $kpi['total_haulers'] += count($units);
            $kpi['active_haulers'] += $activeInFleet;
            $kpi['total_rit'] += $fleetRit;
            $kpi['total_bcm'] += $fleetBcm;
            $kpi['cycle_sum'] += $fleetCycleSum;
            $kpi['dist_sum'] += $fleetDistSum;

            $wdCoords = $targetDisposal && isset(self::DISPOSAL_ZONES[$targetDisposal])
                ? self::DISPOSAL_ZONES[$targetDisposal]
                : null;

            $computedFleets[] = [
                'id'               => $fleet->id,
                'mcc_area'         => $normArea,
                'mcc_area_label'   => FleetSetting::mccAreaLabel($normArea),
                'mcc_area_order'   => FleetSetting::mccAreaOrder($normArea),
                'exca_code'        => $fleet->pc_code,
                'front_name'       => $fleetPosisi,
                'status'           => $fleetStatus,
                'total_haulers'    => count($units),
                'active_haulers'   => $activeInFleet,
                'total_rit'        => $fleetRit,
                'total_bcm'        => $fleetBcm,
                'avg_cycle_min'    => $avgCycle,
                'avg_dist_km'      => $avgDist,
                'avg_speed_kmh'    => $avgSpeed,
                'target_disposal'  => $targetDisposal ?? '-',
                'disposal_lat'     => $wdCoords['lat'] ?? null,
                'disposal_lng'     => $wdCoords['lng'] ?? null,
                'cluster'          => [
                    'lat'          => $centerLat,
                    'lng'          => $centerLng,
                    'radius_m'     => self::LOADING_RADIUS_M,
                    'is_relocated' => $isRelocated,
                    'sample_count' => $cluster?->sample_count ?? 0,
                ],
                'haulers'          => $haulerSummaries,
            ];
        }

        $odMatrix = collect($odBuckets)->map(function ($b) {
            return [
                'mcc_area'       => $b['mcc_area'],
                'mcc_area_label' => $b['mcc_area_label'],
                'front_name'     => $b['front_name'],
                'disposal_name'  => $b['disposal_name'],
                'rit_count'      => $b['rit_count'],
                'est_bcm'        => $b['est_bcm'],
                'avg_dist_km'    => $b['rit_count'] > 0 ? round($b['dist_sum'] / $b['rit_count'], 2) : 0,
                'avg_cycle_min'  => $b['rit_count'] > 0 ? round($b['cycle_sum'] / $b['rit_count'], 1) : 0,
            ];
        })->sortByDesc('rit_count')->values()->all();

        usort($movingVehicles, function (array $a, array $b) {
            $aMoving = ($a['speed_kmh'] ?? 0) > 0 ? 1 : 0;
            $bMoving = ($b['speed_kmh'] ?? 0) > 0 ? 1 : 0;
            if ($aMoving !== $bMoving) {
                return $bMoving <=> $aMoving;
            }
            $tsCmp = ($b['gps_ts'] ?? 0) <=> ($a['gps_ts'] ?? 0);
            if ($tsCmp !== 0) {
                return $tsCmp;
            }
            return ($b['speed_kmh'] ?? 0) <=> ($a['speed_kmh'] ?? 0);
        });

        $unassignedRitCount = RitasiTrip::where('shift_date', $shiftDate)
            ->where('shift_number', $shiftNumber)
            ->where('status', 'SAH')
            ->count();

        $lastProcessed = RitasiUnitState::where('shift_date', $shiftDate)
            ->where('shift_number', $shiftNumber)
            ->max('last_gps_at');

        return [
            'kpi' => [
                'total_rit'       => $kpi['total_rit'],
                'total_bcm'       => $kpi['total_bcm'],
                'avg_cycle_time'  => $kpi['total_rit'] > 0 ? round($kpi['cycle_sum'] / $kpi['total_rit'], 1) : 0,
                'avg_dist_km'     => $kpi['total_rit'] > 0 ? round($kpi['dist_sum'] / $kpi['total_rit'], 2) : 0,
                'total_exca'      => $kpi['total_exca'],
                'rfu_exca'        => $kpi['rfu_exca'],
                'bd_exca'         => $kpi['bd_exca'],
                'total_haulers'   => $kpi['total_haulers'],
                'active_haulers'  => $kpi['active_haulers'],
            ],
            'computedFleets' => $computedFleets,
            'odMatrix'       => $odMatrix,
            'hourlyStats'    => array_values($hourlyBuckets),
            'movingVehicles' => $movingVehicles,
            'referenceZones' => [
                'map_bounds'       => self::MAP_BOUNDS,
                'utara_map_bounds' => self::UTARA_MAP_BOUNDS,
                'map_center'       => self::MAP_CENTER,
                'disposal_zones'   => self::DISPOSAL_ZONES,
                'front_zones'      => self::FRONT_ZONES,
            ],
            'minePlans'       => $this->getActiveMinePlans(),
            'suggestedBounds' => $this->getSuggestedAreaBounds($shiftDate, $shiftNumber),
            'activeMinePlan'  => $this->getActiveMinePlan($requestedArea),
            'positions'       => $positions,
            'meta'           => [
                'date'                 => $shiftDate,
                'shift_number'         => $shiftNumber,
                'shift_label'          => $bounds['label'],
                'has_settings'         => $hasSettings,
                'setting_inherited'    => $target['inherited'] ?? false,
                'setting_source'       => $target['source_label'] ?? null,
                'background_rit_total' => $unassignedRitCount,
                'last_processed_wita'  => $lastProcessed ? Carbon::parse($lastProcessed)->format('d M Y H:i:s') . ' WITA' : null,
                'updated_at_wita'      => Carbon::now(config('app.timezone', 'Asia/Makassar'))->format('d M Y H:i:s') . ' WITA',
            ],
        ];
    }

    /**
     * Drill-down riwayat siklus ritasi per EXCA (opsional filter 1 unit).
     */
    public function getTripsForExca(string $date, int $shiftNumber, string $excaCode, ?string $authorizedArea = null, ?string $unitFilter = null): ?array
    {
        $bounds = $this->shiftBounds($date, $shiftNumber);
        $shiftStr = $bounds['shift'];
        $target = $this->fleetSpeedService->resolveManagedShiftTarget($bounds['date'], $shiftStr, $authorizedArea);

        $fleetQuery = FleetSetting::with('units')
            ->where('fleet_date', $target['date'])
            ->where('shift', $target['shift'])
            ->where('pc_code', $excaCode);

        if ($authorizedArea !== null) {
            $fleetQuery->where('mcc_area', $authorizedArea);
        }

        $fleets = $fleetQuery->get();
        if ($fleets->isEmpty()) {
            return null;
        }

        $deviceIndex = $this->fleetSpeedService->getDeviceIndex();
        $deviceIds = [];
        $unitCodeByDeviceId = [];

        foreach ($fleets as $fleet) {
            foreach ($fleet->units as $unit) {
                $displayHd = self::extractDisplayUnitCode($unit->hd_code);
                if ($unitFilter !== null && $unitFilter !== '' && strtoupper($displayHd) !== strtoupper(trim($unitFilter)) && strtoupper($unit->hd_code) !== strtoupper(trim($unitFilter))) {
                    continue;
                }
                $matched = !empty($unit->device_id)
                    ? ($deviceIndex['by_id'][(string) $unit->device_id] ?? null)
                    : $this->fleetSpeedService->matchDevice($unit->hd_code, $deviceIndex);

                if ($matched) {
                    $cid = (string) $matched['device_id'];
                    $deviceIds[$cid] = $cid;
                    $unitCodeByDeviceId[$cid] = $displayHd;
                }
            }
        }

        $trips = [];
        if (!empty($deviceIds)) {
            $trips = RitasiTrip::where('shift_date', $bounds['date'])
                ->where('shift_number', $shiftNumber)
                ->whereIn('device_id', array_values($deviceIds))
                ->orderBy('loading_started_at', 'desc')
                ->get()
                ->map(function (RitasiTrip $tr) use ($unitCodeByDeviceId, $fleets) {
                    $firstFleet = $fleets->first();
                    return [
                        'id'               => $tr->id,
                        'device_id'        => $tr->device_id,
                        'hauler_unit'      => $unitCodeByDeviceId[$tr->device_id] ?? self::extractDisplayUnitCode($tr->hd_code),
                        'exca_code'        => $firstFleet?->pc_code,
                        'front_name'       => $firstFleet?->posisi ?: ($tr->front_name ?? '-'),
                        'disposal_name'    => $tr->disposal_name ?: '-',
                        'loading_started'  => $tr->loading_started_at?->format('H:i:s'),
                        'loading_ended'    => $tr->loading_ended_at?->format('H:i:s'),
                        'dumping_at'       => $tr->dumping_at?->format('H:i:s'),
                        'dist_km'          => round((float) $tr->dist_km, 2),
                        'cycle_time_min'   => round((float) $tr->cycle_time_min, 1),
                        'avg_speed_kmh'    => round((float) $tr->avg_speed_kmh, 1),
                        'vessel_bcm'       => (int) $tr->vessel_bcm,
                        'status'           => $tr->status,
                    ];
                })->values()->all();
        }

        $first = $fleets->first();
        return [
            'exca_code'      => $first->pc_code,
            'front_name'     => $first->posisi ?: '-',
            'mcc_area'       => FleetSetting::normalizeMccArea($first->mcc_area) ?? 'UMUM',
            'mcc_area_label' => FleetSetting::mccAreaLabel($first->mcc_area),
            'shift_label'    => $bounds['label'],
            'unit_filter'    => $unitFilter,
            'trips'          => $trips,
        ];
    }

    /**
     * Endpoint ringan Live Tracking (independen dari ritasi:process & zero dashboard rebuild).
     * Membaca koordinat & trail 15 titik terkini dari Redis HMGET secara batch,
     * dengan fallback otomatis ke RitasiUnitState jika Redis kosong atau mati.
     */
    public function getLivePositions(string $date, int $shiftNumber, array $filters = [], ?string $liveHashKey = null): array
    {
        $bounds = $this->shiftBounds($date, $shiftNumber);
        $shiftDate = $bounds['date'];
        $requestedArea = !empty($filters['mcc_area'])
            ? FleetSetting::normalizeMccArea((string) $filters['mcc_area'])
            : null;

        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        $areaKey = $requestedArea ? preg_replace('/[^A-Z0-9_]/', '_', $requestedArea) : 'ALL';
        $rosterCacheKey = "fleet_tracking_live_roster_v1_{$version}_{$shiftDate}_s{$shiftNumber}_{$areaKey}";

        $roster = Cache::remember($rosterCacheKey, 20, function () use ($bounds, $requestedArea) {
            return $this->buildLiveRosterPayload($bounds, $requestedArea);
        });

        $search = trim(strtolower((string) ($filters['search'] ?? '')));
        $posisiFilter = strtoupper(trim((string) ($filters['posisi'] ?? '')));
        $statusFilter = strtoupper(trim((string) ($filters['status'] ?? '')));

        $filteredRoster = array_values(array_filter($roster, function (array $item) use ($search, $posisiFilter, $statusFilter) {
            if ($posisiFilter !== '' && strtoupper((string) ($item['front_name'] ?? '')) !== $posisiFilter) {
                return false;
            }
            if ($statusFilter !== '' && $statusFilter !== 'ALL' && strtoupper((string) ($item['exca_status'] ?? '')) !== $statusFilter) {
                return false;
            }
            if ($search !== '') {
                $hay = strtolower(
                    ($item['exca_code'] ?? '') . ' ' .
                    ($item['front_name'] ?? '') . ' ' .
                    ($item['exca_status'] ?? '') . ' ' .
                    ($item['hd_code'] ?? '')
                );
                if (!str_contains($hay, $search)) {
                    return false;
                }
            }
            return true;
        }));

        if (empty($filteredRoster)) {
            return [
                'vehicles'        => [],
                'updated_at_wita' => Carbon::now(config('app.timezone', 'Asia/Makassar'))->format('d M Y H:i:s') . ' WITA',
            ];
        }

        $deviceIds = array_values(array_unique(array_column($filteredRoster, 'device_id')));
        $redisPositions = $this->livePositionCache->getPositions(
            $deviceIds,
            $liveHashKey ?? LivePositionCacheService::HASH_KEY
        );

        $nowTs = Carbon::now(config('app.timezone', 'Asia/Makassar'))->timestamp;
        $vehicles = [];
        $fallbackTrailDeviceIds = [];

        foreach ($filteredRoster as $item) {
            $cid = $item['device_id'];
            $rp = $redisPositions[$cid] ?? null;

            $stateTs = (int) ($item['state_gps_ts'] ?? 0);
            $redisTs = (int) ($rp['gps_ts'] ?? 0);
            $hasStateCoords = $item['state_lat'] !== null && $item['state_lng'] !== null;
            $hasRedisCoords = is_array($rp) && isset($rp['lat'], $rp['lng']);

            if ($hasRedisCoords && ($redisTs >= $stateTs || !$hasStateCoords)) {
                $trail = [];
                if (!empty($rp['trail']) && is_array($rp['trail'])) {
                    $trail = array_slice($rp['trail'], -LivePositionCacheService::MAX_TRAIL_POINTS);
                }

                $gpsTimeFull = (string) ($rp['gps_time'] ?? '');
                $gpsShortTime = strlen($gpsTimeFull) >= 19 ? substr($gpsTimeFull, 11, 8) : ($gpsTimeFull ?: '-');

                $vehicles[] = [
                    'device_id'      => $cid,
                    'hd_code'        => $item['hd_code'],
                    'exca_code'      => $item['exca_code'],
                    'mcc_area'       => $item['mcc_area'],
                    'mcc_area_label' => $item['mcc_area_label'],
                    'front_name'     => $item['front_name'],
                    'disposal_name'  => $item['disposal_name'],
                    'phase'          => $item['phase'],
                    'lat'            => (float) $rp['lat'],
                    'lng'            => (float) $rp['lng'],
                    'speed_kmh'      => round((float) ($rp['speed_kmh'] ?? 0), 1),
                    'direction'      => (int) ($rp['direction'] ?? 0),
                    'gps_time'       => $gpsShortTime,
                    'gps_ts'         => $redisTs,
                    'gps_age_sec'    => $redisTs > 0 ? max(0, $nowTs - $redisTs) : null,
                    'rit_count'      => $item['rit_count'],
                    'vessel_bcm'     => $item['vessel_bcm'],
                    'online_status'  => $rp['online_status'] ?? null,
                    'source'         => $rp['source'] ?? 'redis',
                    'trail'          => $trail,
                ];
            } elseif ($hasStateCoords) {
                $fallbackTrailDeviceIds[] = $cid;
                $vehicles[] = [
                    'device_id'      => $cid,
                    'hd_code'        => $item['hd_code'],
                    'exca_code'      => $item['exca_code'],
                    'mcc_area'       => $item['mcc_area'],
                    'mcc_area_label' => $item['mcc_area_label'],
                    'front_name'     => $item['front_name'],
                    'disposal_name'  => $item['disposal_name'],
                    'phase'          => $item['phase'],
                    'lat'            => (float) $item['state_lat'],
                    'lng'            => (float) $item['state_lng'],
                    'speed_kmh'      => round((float) ($item['state_speed_kmh'] ?? 0), 1),
                    'direction'      => (int) ($item['state_direction'] ?? 0),
                    'gps_time'       => $item['state_gps_time'] ?: '-',
                    'gps_ts'         => $stateTs,
                    'gps_age_sec'    => $stateTs > 0 ? max(0, $nowTs - $stateTs) : null,
                    'rit_count'      => $item['rit_count'],
                    'vessel_bcm'     => $item['vessel_bcm'],
                    'online_status'  => $rp['online_status'] ?? null,
                    'source'         => 'ritasi_state_fallback',
                    'trail'          => [],
                ];
            }
        }

        // Hanya query gps_tracks_raw untuk unit yang gagal/belum ada di Redis (zero scan saat Redis normal)
        if (!empty($fallbackTrailDeviceIds) && $liveHashKey === null) {
            $trailsByDevice = $this->fetchFallbackTrails($fallbackTrailDeviceIds, $bounds);
            foreach ($vehicles as &$v) {
                if ($v['source'] === 'ritasi_state_fallback' && isset($trailsByDevice[$v['device_id']])) {
                    $v['trail'] = $trailsByDevice[$v['device_id']];
                }
            }
            unset($v);
        }

        usort($vehicles, function (array $a, array $b) {
            $aMoving = ($a['speed_kmh'] ?? 0) > 0 ? 1 : 0;
            $bMoving = ($b['speed_kmh'] ?? 0) > 0 ? 1 : 0;
            if ($aMoving !== $bMoving) {
                return $bMoving <=> $aMoving;
            }
            $tsCmp = ($b['gps_ts'] ?? 0) <=> ($a['gps_ts'] ?? 0);
            if ($tsCmp !== 0) {
                return $tsCmp;
            }
            return ($b['speed_kmh'] ?? 0) <=> ($a['speed_kmh'] ?? 0);
        });

        return [
            'vehicles'        => $vehicles,
            'updated_at_wita' => Carbon::now(config('app.timezone', 'Asia/Makassar'))->format('d M Y H:i:s') . ' WITA',
        ];
    }

    /**
     * Roster ringan untuk endpoint Live Tracking: batch load FleetSetting, RitasiUnitState, dan RitasiTrip count (zero N+1).
     */
    private function buildLiveRosterPayload(array $bounds, ?string $requestedArea): array
    {
        $shiftDate = $bounds['date'];
        $shiftNumber = $bounds['shift_number'];
        $shiftStr = $bounds['shift'];

        $target = $this->fleetSpeedService->resolveManagedShiftTarget($shiftDate, $shiftStr, $requestedArea);
        $fleetQuery = FleetSetting::with('units')
            ->where('fleet_date', $target['date'])
            ->where('shift', $target['shift'])
            ->orderBy('pc_code');

        if ($requestedArea !== null) {
            $fleetQuery->where('mcc_area', $requestedArea);
        }

        $fleets = $fleetQuery->get();
        if ($fleets->isEmpty()) {
            return [];
        }

        $deviceIndex = $this->fleetSpeedService->getDeviceIndex();
        $rosterDraft = [];
        $allDeviceIds = [];
        $seen = [];

        foreach ($fleets as $fleet) {
            $normArea = FleetSetting::normalizeMccArea($fleet->mcc_area) ?? 'UMUM';
            $fleetStatus = strtoupper(trim((string) ($fleet->status ?: 'RFU')));
            $fleetPosisi = trim((string) ($fleet->posisi ?: '-'));
            $refZone = $this->resolveFrontReference($fleetPosisi);
            $defaultDisposal = $refZone['default_disposal'] ?? '-';

            foreach ($fleet->units as $unit) {
                $matched = !empty($unit->device_id)
                    ? ($deviceIndex['by_id'][(string) $unit->device_id] ?? null)
                    : $this->fleetSpeedService->matchDevice($unit->hd_code, $deviceIndex);

                if (!$matched) {
                    continue;
                }

                $cid = (string) $matched['device_id'];
                if ($cid === '' || isset($seen[$cid])) {
                    continue;
                }
                $seen[$cid] = true;
                $allDeviceIds[] = $cid;

                $displayHd = self::extractDisplayUnitCode($unit->hd_code);
                $rosterDraft[] = [
                    'device_id'        => $cid,
                    'hd_code'          => $displayHd,
                    'exca_code'        => $fleet->pc_code,
                    'exca_status'      => $fleetStatus,
                    'mcc_area'         => $normArea,
                    'mcc_area_label'   => FleetSetting::mccAreaLabel($normArea),
                    'front_name'       => $fleetPosisi,
                    'default_disposal' => $defaultDisposal,
                    'vessel_bcm'       => self::resolveVesselBcm($displayHd),
                ];
            }
        }

        if (empty($allDeviceIds)) {
            return [];
        }

        $statesByDevice = RitasiUnitState::where('shift_date', $shiftDate)
            ->where('shift_number', $shiftNumber)
            ->whereIn('device_id', $allDeviceIds)
            ->get([
                'device_id', 'phase', 'disposal_name', 'last_lat', 'last_lng',
                'last_speed_kmh', 'last_direction', 'last_gps_at',
            ])
            ->keyBy('device_id');

        $tripCounts = RitasiTrip::selectRaw('device_id, COUNT(*) as rit_count')
            ->where('shift_date', $shiftDate)
            ->where('shift_number', $shiftNumber)
            ->where('status', 'SAH')
            ->whereIn('device_id', $allDeviceIds)
            ->groupBy('device_id')
            ->pluck('rit_count', 'device_id')
            ->all();

        $out = [];
        foreach ($rosterDraft as $row) {
            $cid = $row['device_id'];
            $st = $statesByDevice->get($cid);
            $out[] = [
                'device_id'       => $cid,
                'hd_code'         => $row['hd_code'],
                'exca_code'       => $row['exca_code'],
                'exca_status'     => $row['exca_status'],
                'mcc_area'        => $row['mcc_area'],
                'mcc_area_label'  => $row['mcc_area_label'],
                'front_name'      => $row['front_name'],
                'disposal_name'   => $st?->disposal_name ?: $row['default_disposal'],
                'phase'           => $st?->phase ?: 'IDLE',
                'rit_count'       => (int) ($tripCounts[$cid] ?? 0),
                'vessel_bcm'      => $row['vessel_bcm'],
                'state_lat'       => $st?->last_lat !== null ? (float) $st->last_lat : null,
                'state_lng'       => $st?->last_lng !== null ? (float) $st->last_lng : null,
                'state_speed_kmh' => $st ? round((float) $st->last_speed_kmh, 1) : 0.0,
                'state_direction' => $st ? (int) $st->last_direction : 0,
                'state_gps_time'  => ($st && $st->last_gps_at) ? $st->last_gps_at->format('H:i:s') : null,
                'state_gps_ts'    => ($st && $st->last_gps_at) ? $st->last_gps_at->timestamp : 0,
            ];
        }

        return $out;
    }

    private function fetchFallbackTrails(array $deviceIds, array $bounds): array
    {
        $cacheKey = 'ft_live_trails_fb_' . md5(json_encode([$bounds['date'], $bounds['shift_number'], $deviceIds]));

        return Cache::remember($cacheKey, 12, function () use ($deviceIds, $bounds) {
            if (empty($deviceIds)) {
                return [];
            }

            $devices = Device::whereIn('device_id', $deviceIds)->get(['device_id', 'imei']);
            $lookupToCanonical = [];
            foreach ($devices as $dev) {
                $cid = (string) $dev->device_id;
                $lookupToCanonical[$cid] = $cid;
                $trimmed = ltrim($cid, '0');
                if ($trimmed !== '') {
                    $lookupToCanonical[$trimmed] = $cid;
                }
                if (!empty($dev->imei)) {
                    $lookupToCanonical[trim((string) $dev->imei)] = $cid;
                }
            }

            $endCarbon = Carbon::now(config('app.timezone', 'Asia/Makassar'));
            if ($endCarbon->gt($bounds['end'])) {
                $endCarbon = $bounds['end']->copy();
            }
            $startCarbon = $endCarbon->copy()->subMinutes(8);
            if ($startCarbon->lt($bounds['start'])) {
                $startCarbon = $bounds['start']->copy();
            }

            $rows = DB::table('gps_tracks_raw')
                ->select(['device_id', 'latitude', 'longitude', 'speed', 'speed_decimal', 'direction', 'gps_time'])
                ->whereIn('device_id', array_keys($lookupToCanonical))
                ->where('gps_time', '>=', $startCarbon->format('Y-m-d H:i:s'))
                ->where('gps_time', '<=', $endCarbon->format('Y-m-d H:i:s'))
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('gps_time', 'asc')
                ->get();

            $trails = [];
            foreach ($rows as $row) {
                $lat = (float) $row->latitude;
                $lng = (float) $row->longitude;
                if (abs($lat) < 0.05 || abs($lng) < 50.0) {
                    continue;
                }
                $cid = $lookupToCanonical[(string) $row->device_id] ?? (string) $row->device_id;
                $trails[$cid][] = [
                    'lat'       => $lat,
                    'lng'       => $lng,
                    'speed'     => round((float) ($row->speed_decimal ?? $row->speed ?? 0), 1),
                    'direction' => (int) ($row->direction ?? 0),
                    'time'      => substr((string) $row->gps_time, 11, 8),
                ];
            }

            foreach ($trails as $cid => $pts) {
                if (count($pts) > LivePositionCacheService::MAX_TRAIL_POINTS) {
                    $trails[$cid] = array_slice($pts, -LivePositionCacheService::MAX_TRAIL_POINTS);
                }
            }

            return $trails;
        });
    }

    public function getSuggestedAreaBounds(string $date, int $shiftNumber): array
    {
        $suggested = [
            'SELATAN' => self::MAP_BOUNDS,
            'UTARA'   => self::UTARA_MAP_BOUNDS,
        ];

        $shiftStr = $this->shiftString($shiftNumber);
        $target = $this->fleetSpeedService->resolveManagedShiftTarget($date, $shiftStr, null);
        $fleets = FleetSetting::with('units')
            ->where('fleet_date', $target['date'])
            ->where('shift', $target['shift'])
            ->whereIn('mcc_area', ['UTARA', 'SELATAN'])
            ->get();

        if ($fleets->isEmpty()) {
            return $suggested;
        }

        $deviceIndex = $this->fleetSpeedService->getDeviceIndex();
        $areaDeviceIds = ['UTARA' => [], 'SELATAN' => []];
        foreach ($fleets as $fleet) {
            $area = FleetSetting::normalizeMccArea($fleet->mcc_area);
            if (!in_array($area, ['UTARA', 'SELATAN'], true)) {
                continue;
            }
            foreach ($fleet->units as $unit) {
                $matched = !empty($unit->device_id)
                    ? ($deviceIndex['by_id'][(string) $unit->device_id] ?? null)
                    : $this->fleetSpeedService->matchDevice($unit->hd_code, $deviceIndex);
                if ($matched) {
                    $areaDeviceIds[$area][] = (string) $matched['device_id'];
                }
            }
        }

        foreach (['UTARA', 'SELATAN'] as $area) {
            if (empty($areaDeviceIds[$area])) {
                continue;
            }
            $states = RitasiUnitState::where('shift_date', $date)
                ->where('shift_number', $shiftNumber)
                ->whereIn('device_id', array_unique($areaDeviceIds[$area]))
                ->whereNotNull('last_lat')
                ->whereNotNull('last_lng')
                ->get(['last_lat', 'last_lng']);

            $lats = [];
            $lngs = [];
            foreach ($states as $st) {
                $lat = (float) $st->last_lat;
                $lng = (float) $st->last_lng;
                if (abs($lat) >= 0.05 && abs($lng) >= 50.0) {
                    $lats[] = $lat;
                    $lngs[] = $lng;
                }
            }

            if (count($lats) >= 2) {
                $pad = 0.012;
                $suggested[$area] = [
                    [round(min($lats) - $pad, 6), round(min($lngs) - $pad, 6)],
                    [round(max($lats) + $pad, 6), round(max($lngs) + $pad, 6)],
                ];
            }
        }

        return $suggested;
    }

    public function getActiveMinePlans(): array
    {
        $selatan = $this->formatMinePlanLayer(
            MinePlanLayer::where('is_active', true)
                ->whereIn('mcc_area', ['SELATAN', 'ALL'])
                ->orderByRaw("FIELD(mcc_area, 'SELATAN', 'ALL')")
                ->orderByDesc('id')
                ->first(),
            'SELATAN'
        );

        $utara = $this->formatMinePlanLayer(
            MinePlanLayer::where('is_active', true)
                ->where('mcc_area', 'UTARA')
                ->orderByDesc('id')
                ->first(),
            'UTARA'
        );

        return [
            'SELATAN' => $selatan,
            'UTARA'   => $utara,
        ];
    }

    public function getActiveMinePlan(?string $mccArea = null): ?array
    {
        $plans = $this->getActiveMinePlans();
        if ($mccArea && strtoupper($mccArea) === 'UTARA') {
            return $plans['UTARA'] ?? $plans['SELATAN'];
        }
        return $plans['SELATAN'] ?? $plans['UTARA'];
    }

    public function formatMinePlanLayer(?MinePlanLayer $layer, string $fallbackArea = 'SELATAN'): ?array
    {
        if (!$layer || !Storage::disk('public')->exists($layer->file_path)) {
            return null;
        }

        $hasRendered = !empty($layer->rendered_path) && Storage::disk('public')->exists($layer->rendered_path);
        $area = in_array(strtoupper((string) $layer->mcc_area), ['UTARA', 'SELATAN'], true)
            ? strtoupper((string) $layer->mcc_area)
            : $fallbackArea;

        return [
            'id'              => $layer->id,
            'mcc_area'        => $area,
            'file_name'       => $layer->file_name,
            'file_ext'        => strtolower((string) $layer->file_ext),
            'file_url'        => route('frontend.fleet-tracking.mine-plan.file', ['id' => $layer->id]),
            'rendered_url'    => $hasRendered ? route('frontend.fleet-tracking.mine-plan.file', ['id' => $layer->id, 'type' => 'rendered']) : null,
            'has_rendered'    => $hasRendered,
            'default_opacity' => (float) ($layer->default_opacity ?: 0.90),
            'bounds'          => [
                [(float) $layer->bounds_sw_lat, (float) $layer->bounds_sw_lng],
                [(float) $layer->bounds_ne_lat, (float) $layer->bounds_ne_lng],
            ],
            'updated_at'      => $layer->updated_at?->format('d M Y H:i'),
        ];
    }

    public function saveMinePlanUpload(
        UploadedFile $file,
        string $mccArea = 'SELATAN',
        ?int $userId = null,
        ?UploadedFile $renderedFile = null,
        ?array $bounds = null
    ): MinePlanLayer {
        Storage::disk('public')->makeDirectory('mine_plans');
        $storedPath = Storage::disk('public')->putFile('mine_plans', $file);
        if (!$storedPath) {
            throw new \RuntimeException('File gagal ditulis ke folder storage/app/public/mine_plans. Periksa izin tulis direktori.');
        }

        $renderedPath = null;
        if ($renderedFile) {
            Storage::disk('public')->makeDirectory('mine_plans/rendered');
            $renderedPath = Storage::disk('public')->putFile('mine_plans/rendered', $renderedFile) ?: null;
        }

        $normArea = strtoupper(trim($mccArea)) === 'UTARA' ? 'UTARA' : 'SELATAN';
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'pdf');

        $deactivateAreas = $normArea === 'SELATAN' ? ['SELATAN', 'ALL'] : ['UTARA'];
        MinePlanLayer::where('is_active', true)->whereIn('mcc_area', $deactivateAreas)->update(['is_active' => false]);

        $defaultBounds = $normArea === 'UTARA' ? self::UTARA_MAP_BOUNDS : self::MAP_BOUNDS;
        $useBounds = (is_array($bounds) && count($bounds) === 2) ? $bounds : $defaultBounds;

        $layer = MinePlanLayer::create([
            'mcc_area'        => $normArea,
            'file_name'       => $file->getClientOriginalName(),
            'file_path'       => $storedPath,
            'rendered_path'   => $renderedPath,
            'mime_type'       => $file->getClientMimeType(),
            'file_ext'        => $ext,
            'bounds_sw_lat'   => (float) $useBounds[0][0],
            'bounds_sw_lng'   => (float) $useBounds[0][1],
            'bounds_ne_lat'   => (float) $useBounds[1][0],
            'bounds_ne_lng'   => (float) $useBounds[1][1],
            'default_opacity' => 0.90,
            'is_active'       => true,
            'uploaded_by'     => $userId,
        ]);

        $this->invalidateCache();

        return $layer;
    }

    /**
     * Kumpulkan seluruh unit Hauler (HD & DT) beserta varians ID lookup-nya.
     */
    private function getHaulerDevices(string $shiftDate, string $shiftStr): array
    {
        $devices = Device::select(['device_id', 'device_name', 'unit_code', 'group_name', 'series', 'imei', 'status'])
            ->get();

        $forcedSettingIds = FleetSettingUnit::whereHas('fleetSetting', function ($q) use ($shiftDate, $shiftStr) {
            $q->where('fleet_date', $shiftDate)->where('shift', $shiftStr);
        })->pluck('device_id')->filter()->flip()->all();

        $result = [];
        foreach ($devices as $dev) {
            $nameUpper = strtoupper(trim((string) ($dev->device_name ?? '')));
            $metaUpper = strtoupper(trim((string) ($dev->group_name ?? '') . ' ' . (string) ($dev->series ?? '')));
            $cid = (string) $dev->device_id;

            $isHauler = preg_match('/-(HD|DT|OHT)-/', $nameUpper)
                || preg_match('/\b(HD|DT|OHT|VOLVO|HINO|773|465|785)\b/', $metaUpper)
                || isset($forcedSettingIds[$cid]);

            if (!$isHauler) {
                continue;
            }

            $lookupIds = array_values(array_unique(array_filter([
                $cid,
                ltrim($cid, '0'),
                trim((string) ($dev->imei ?? '')),
            ])));

            $result[$cid] = [
                'device_id'  => $cid,
                'hd_code'    => self::extractDisplayUnitCode($dev->unit_code ?: $dev->device_name ?: $cid),
                'lookup_ids' => $lookupIds,
            ];
        }

        return $result;
    }

    private function hydrateStateContext(?RitasiUnitState $prev): array
    {
        if ($prev && is_array($prev->state_json) && !empty($prev->state_json)) {
            return $prev->state_json;
        }

        return [
            'phase'              => 'IDLE',
            'phase_started_at'   => null,
            'stop_start_at'      => null,
            'stop_last_at'       => null,
            'stop_lat'           => null,
            'stop_lng'           => null,
            'stop_samples'       => 0,
            'loading_started_at' => null,
            'loading_ended_at'   => null,
            'loading_lat'        => null,
            'loading_lng'        => null,
            'front_name'         => null,
            'hauling_dist_m'     => 0.0,
            'hauling_eligible'   => false,
            'hauling_speed_sum'  => 0.0,
            'hauling_speed_cnt'  => 0,
            'dumping_started_at' => null,
            'dumping_ended_at'   => null,
            'dumping_lat'        => null,
            'dumping_lng'        => null,
            'dumping_samples'    => 0,
            'disposal_name'      => null,
            'last_lat'           => null,
            'last_lng'           => null,
            'last_at'            => null,
            'last_speed'         => 0.0,
            'last_direction'     => 0,
        ];
    }

    /**
     * Trip State Machine (4 Fase) per unit Hauler secara berurutan per titik GPS.
     */
    private function advanceStateMachine(
        array &$ctx,
        array $points,
        array $dev,
        string $shiftDate,
        int $shiftNumber,
        Carbon $shiftStart,
        Carbon $shiftEnd
    ): array {
        $completedTrips = [];

        foreach ($points as $pt) {
            $lat = $pt['lat'];
            $lng = $pt['lng'];
            $speed = $pt['speed'];
            $dir = $pt['direction'];
            $gpsTime = $pt['gps_time'];
            $ts = strtotime($gpsTime);

            if ($ctx['last_lat'] !== null && $ctx['last_at'] !== null) {
                $prevTs = strtotime((string) $ctx['last_at']);
                $dt = max(0, $ts - $prevTs);
                $stepM = self::haversineMeters((float) $ctx['last_lat'], (float) $ctx['last_lng'], $lat, $lng);

                // Abaikan lonjakan koordinat GPS tidak wajar (> 45 m/s ~ 162 km/h)
                if ($dt > 0 && ($stepM / $dt) > 45.0) {
                    continue;
                }

                // Jika terjadi jeda GPS > 45 menit (mati mesin/parkir), reset siklus berjalan
                if ($dt > 2700) {
                    $ctx['phase'] = 'IDLE';
                    $ctx['phase_started_at'] = $gpsTime;
                    $this->resetLoadingCycle($ctx);
                    $this->resetStopEpisode($ctx);
                }
            } else {
                $stepM = 0.0;
            }

            if ($ctx['phase'] === 'IDLE' || $ctx['phase'] === 'RETURNING') {
                if ($speed <= self::LOADING_MAX_SPEED_KMH) {
                    if ($ctx['stop_start_at'] === null) {
                        $ctx['stop_start_at'] = $gpsTime;
                        $ctx['stop_last_at'] = $gpsTime;
                        $ctx['stop_lat'] = $lat;
                        $ctx['stop_lng'] = $lng;
                        $ctx['stop_samples'] = 1;
                    } else {
                        $anchorDist = self::haversineMeters((float) $ctx['stop_lat'], (float) $ctx['stop_lng'], $lat, $lng);
                        if ($anchorDist <= self::LOADING_RADIUS_M) {
                            $n = (int) $ctx['stop_samples'];
                            $ctx['stop_lat'] = (((float) $ctx['stop_lat'] * $n) + $lat) / ($n + 1);
                            $ctx['stop_lng'] = (((float) $ctx['stop_lng'] * $n) + $lng) / ($n + 1);
                            $ctx['stop_samples'] = $n + 1;
                            $ctx['stop_last_at'] = $gpsTime;

                            $dwellSec = $ts - strtotime((string) $ctx['stop_start_at']);
                            $nearDisposal = $this->isInsideDisposalZone((float) $ctx['stop_lat'], (float) $ctx['stop_lng'], 180.0);

                            if ($dwellSec >= self::LOADING_MIN_SECONDS && $nearDisposal === null) {
                                $ctx['phase'] = 'LOADING';
                                $ctx['phase_started_at'] = $ctx['stop_start_at'];
                                $ctx['loading_started_at'] = $ctx['stop_start_at'];
                                $ctx['loading_ended_at'] = $gpsTime;
                                $ctx['loading_lat'] = round((float) $ctx['stop_lat'], 7);
                                $ctx['loading_lng'] = round((float) $ctx['stop_lng'], 7);
                                $ctx['front_name'] = $this->nearestFrontZoneName($ctx['loading_lat'], $ctx['loading_lng']);
                                $ctx['hauling_dist_m'] = 0.0;
                                $ctx['hauling_eligible'] = false;
                                $ctx['hauling_speed_sum'] = 0.0;
                                $ctx['hauling_speed_cnt'] = 0;
                            }
                        } else {
                            // Berpindah titik henti
                            $ctx['stop_start_at'] = $gpsTime;
                            $ctx['stop_last_at'] = $gpsTime;
                            $ctx['stop_lat'] = $lat;
                            $ctx['stop_lng'] = $lng;
                            $ctx['stop_samples'] = 1;
                        }
                    }
                } else {
                    // Tetap simpan stop anchor sebentar jika kecepatan < 5 km/h di radius 75m (manuver antre)
                    if ($ctx['stop_start_at'] !== null) {
                        $anchorDist = self::haversineMeters((float) $ctx['stop_lat'], (float) $ctx['stop_lng'], $lat, $lng);
                        if ($anchorDist > self::LOADING_RADIUS_M || $speed > 5.0) {
                            $this->resetStopEpisode($ctx);
                        }
                    }
                }
            } elseif ($ctx['phase'] === 'LOADING') {
                $loadDist = self::haversineMeters((float) $ctx['loading_lat'], (float) $ctx['loading_lng'], $lat, $lng);
                if ($loadDist <= self::LOADING_RADIUS_M && $speed <= 5.0) {
                    $ctx['loading_ended_at'] = $gpsTime;
                } else {
                    // Fase 2: Unit meninggalkan radius loading -> HAULING
                    $ctx['phase'] = 'HAULING';
                    $ctx['phase_started_at'] = $gpsTime;
                    $ctx['hauling_dist_m'] = $loadDist;
                    $ctx['hauling_eligible'] = $loadDist > self::HAULING_MIN_DIST_M;
                    if ($speed > 0) {
                        $ctx['hauling_speed_sum'] = $speed;
                        $ctx['hauling_speed_cnt'] = 1;
                    }
                    $this->resetStopEpisode($ctx);
                }
            } elseif ($ctx['phase'] === 'HAULING') {
                $ctx['hauling_dist_m'] += $stepM;
                if ($speed > 0) {
                    $ctx['hauling_speed_sum'] += $speed;
                    $ctx['hauling_speed_cnt']++;
                }

                $distFromLoad = self::haversineMeters((float) $ctx['loading_lat'], (float) $ctx['loading_lng'], $lat, $lng);
                if ($ctx['hauling_dist_m'] > self::HAULING_MIN_DIST_M && $distFromLoad > 200.0) {
                    $ctx['hauling_eligible'] = true;
                }

                if ($ctx['hauling_eligible'] && $speed <= self::DUMPING_MAX_SPEED_KMH && $distFromLoad > self::LOADING_RADIUS_M) {
                    if ($ctx['stop_start_at'] === null) {
                        $ctx['stop_start_at'] = $gpsTime;
                        $ctx['stop_last_at'] = $gpsTime;
                        $ctx['stop_lat'] = $lat;
                        $ctx['stop_lng'] = $lng;
                        $ctx['stop_samples'] = 1;
                    } else {
                        $dumpAnchorDist = self::haversineMeters((float) $ctx['stop_lat'], (float) $ctx['stop_lng'], $lat, $lng);
                        if ($dumpAnchorDist <= self::DISPOSAL_RADIUS_M) {
                            $n = (int) $ctx['stop_samples'];
                            $ctx['stop_lat'] = (((float) $ctx['stop_lat'] * $n) + $lat) / ($n + 1);
                            $ctx['stop_lng'] = (((float) $ctx['stop_lng'] * $n) + $lng) / ($n + 1);
                            $ctx['stop_samples'] = $n + 1;
                            $ctx['stop_last_at'] = $gpsTime;

                            $dwellSec = $ts - strtotime((string) $ctx['stop_start_at']);
                            if ($dwellSec >= self::DUMPING_MIN_SECONDS) {
                                // Fase 3: DUMPING
                                $dLat = round((float) $ctx['stop_lat'], 7);
                                $dLng = round((float) $ctx['stop_lng'], 7);
                                $wd = $this->nearestDisposalZone($dLat, $dLng);

                                $ctx['phase'] = 'DUMPING';
                                $ctx['phase_started_at'] = $ctx['stop_start_at'];
                                $ctx['dumping_started_at'] = $ctx['stop_start_at'];
                                $ctx['dumping_ended_at'] = $gpsTime;
                                $ctx['dumping_lat'] = $dLat;
                                $ctx['dumping_lng'] = $dLng;
                                $ctx['disposal_name'] = $wd['name'];
                            }
                        } else {
                            $ctx['stop_start_at'] = $gpsTime;
                            $ctx['stop_last_at'] = $gpsTime;
                            $ctx['stop_lat'] = $lat;
                            $ctx['stop_lng'] = $lng;
                            $ctx['stop_samples'] = 1;
                        }
                    }
                } elseif ($speed > 5.0) {
                    $this->resetStopEpisode($ctx);
                }
            } elseif ($ctx['phase'] === 'DUMPING') {
                $dumpDist = self::haversineMeters((float) $ctx['dumping_lat'], (float) $ctx['dumping_lng'], $lat, $lng);
                if ($dumpDist <= 85.0 && $speed <= 5.0) {
                    $ctx['dumping_ended_at'] = $gpsTime;
                } else {
                    // Fase 4: RETURNING & +1 Rit Sah saat meninggalkan disposal
                    $dumpingAtCarbon = Carbon::parse($gpsTime, config('app.timezone', 'Asia/Makassar'));
                    if ($dumpingAtCarbon->betweenIncluded($shiftStart, $shiftEnd)) {
                        $loadStartCarbon = Carbon::parse((string) $ctx['loading_started_at'], config('app.timezone', 'Asia/Makassar'));
                        $straightKm = self::haversineMeters(
                            (float) $ctx['loading_lat'],
                            (float) $ctx['loading_lng'],
                            (float) $ctx['dumping_lat'],
                            (float) $ctx['dumping_lng']
                        ) / 1000.0;

                        $distKm = round(max((float) $ctx['hauling_dist_m'] / 1000.0, $straightKm * self::ROAD_WINDING_FACTOR), 2);
                        $cycleMin = round(max(1.0, ($ts - $loadStartCarbon->timestamp) / 60.0), 2);
                        $avgSpd = ((int) $ctx['hauling_speed_cnt']) > 0
                            ? round((float) $ctx['hauling_speed_sum'] / (int) $ctx['hauling_speed_cnt'], 2)
                            : 0.0;
                        $isSah = ($distKm >= 0.30 && $cycleMin >= 3.0 && $cycleMin <= 180.0);

                        $completedTrips[] = [
                            'shift_date'         => $shiftDate,
                            'shift_number'       => $shiftNumber,
                            'device_id'          => $dev['device_id'],
                            'hd_code'            => $dev['hd_code'],
                            'trip_key'           => $dev['device_id'] . '_' . $loadStartCarbon->format('YmdHis'),
                            'exca_code'          => null,
                            'front_name'         => $ctx['front_name'] ?: 'FRONT',
                            'disposal_name'      => $ctx['disposal_name'] ?: 'WD-A',
                            'loading_started_at' => $ctx['loading_started_at'],
                            'loading_ended_at'   => $ctx['loading_ended_at'],
                            'dumping_started_at' => $ctx['dumping_started_at'],
                            'dumping_at'         => $gpsTime,
                            'loading_lat'        => $ctx['loading_lat'],
                            'loading_lng'        => $ctx['loading_lng'],
                            'disposal_lat'       => $ctx['dumping_lat'],
                            'disposal_lng'       => $ctx['dumping_lng'],
                            'dist_km'            => $distKm,
                            'cycle_time_min'     => $cycleMin,
                            'avg_speed_kmh'      => $avgSpd,
                            'vessel_bcm'         => self::resolveVesselBcm($dev['hd_code']),
                            'status'             => $isSah ? 'SAH' : 'ANOMALI',
                        ];
                    }

                    $this->resetLoadingCycle($ctx);
                    $this->resetStopEpisode($ctx);
                    $ctx['phase'] = 'RETURNING';
                    $ctx['phase_started_at'] = $gpsTime;
                }
            }

            $ctx['last_lat'] = $lat;
            $ctx['last_lng'] = $lng;
            $ctx['last_at'] = $gpsTime;
            $ctx['last_speed'] = $speed;
            $ctx['last_direction'] = $dir;
        }

        return $completedTrips;
    }

    private function resetStopEpisode(array &$ctx): void
    {
        $ctx['stop_start_at'] = null;
        $ctx['stop_last_at'] = null;
        $ctx['stop_lat'] = null;
        $ctx['stop_lng'] = null;
        $ctx['stop_samples'] = 0;
    }

    private function resetLoadingCycle(array &$ctx): void
    {
        $ctx['loading_started_at'] = null;
        $ctx['loading_ended_at'] = null;
        $ctx['loading_lat'] = null;
        $ctx['loading_lng'] = null;
        $ctx['hauling_dist_m'] = 0.0;
        $ctx['hauling_eligible'] = false;
        $ctx['hauling_speed_sum'] = 0.0;
        $ctx['hauling_speed_cnt'] = 0;
        $ctx['dumping_started_at'] = null;
        $ctx['dumping_ended_at'] = null;
        $ctx['dumping_lat'] = null;
        $ctx['dumping_lng'] = null;
        $ctx['dumping_samples'] = 0;
    }
}

