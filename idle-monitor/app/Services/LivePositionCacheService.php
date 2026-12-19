<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class LivePositionCacheService
{
    public const HASH_KEY = 'fleet:live:positions';
    public const MAX_TRAIL_POINTS = 15;
    public const TRAIL_MAX_AGE_SEC = 900; // 15 menit
    public const KEY_TTL_SEC = 86400; // 24 jam

    private const LUA_UPSERT_POSITION = <<<'LUA'
local raw = redis.call('HGET', KEYS[1], ARGV[1])
local doc = {}
if raw and raw ~= '' then
    local ok, decoded = pcall(cjson.decode, raw)
    if ok and type(decoded) == 'table' then
        doc = decoded
    end
end

local payload = cjson.decode(ARGV[2])
local maxTrail = tonumber(ARGV[3]) or 15
local maxAge = tonumber(ARGV[4]) or 900
local ttlSec = tonumber(ARGV[5]) or 86400

local incomingPts = payload.points or {}
local currentTs = tonumber(doc.gps_ts) or 0
local newestTs = currentTs

for _, pt in ipairs(incomingPts) do
    local pts = tonumber(pt.ts) or 0
    if pts > newestTs then
        newestTs = pts
    end
    if pts >= currentTs then
        currentTs = pts
        doc.device_id = payload.device_id or doc.device_id
        doc.lat = pt.lat
        doc.lng = pt.lng
        doc.speed_kmh = pt.speed
        doc.direction = pt.direction
        doc.acc_state = pt.acc_state
        doc.mode = pt.mode
        doc.precision = pt.precision
        doc.gps_time = pt.gps_time
        doc.gps_ts = pts
        doc.source = payload.source or doc.source
        doc.received_ts = payload.received_ts or pts
    end
end

local trailMap = {}
local minKeepTs = newestTs > maxAge and (newestTs - maxAge) or 0

if type(doc.trail) == 'table' then
    for _, oldPt in ipairs(doc.trail) do
        local ots = tonumber(oldPt.ts) or 0
        if ots >= minKeepTs and ots > 0 then
            trailMap[tostring(ots)] = oldPt
        end
    end
end

for _, pt in ipairs(incomingPts) do
    local pts = tonumber(pt.ts) or 0
    if pts >= minKeepTs and pts > 0 then
        trailMap[tostring(pts)] = {
            lat = pt.lat,
            lng = pt.lng,
            speed = pt.speed,
            direction = pt.direction,
            time = pt.time,
            ts = pts
        }
    end
end

local keys = {}
for k, _ in pairs(trailMap) do
    table.insert(keys, tonumber(k))
end
table.sort(keys)

local startIdx = 1
if #keys > maxTrail then
    startIdx = #keys - maxTrail + 1
end

local trimmed = {}
for i = startIdx, #keys do
    table.insert(trimmed, trailMap[tostring(keys[i])])
end

if #trimmed > 0 then
    doc.trail = trimmed
else
    doc.trail = nil
end

if payload.online_status ~= nil then
    local statusTs = tonumber(payload.status_ts) or 0
    local prevStatusTs = tonumber(doc.status_ts) or 0
    if statusTs >= prevStatusTs then
        doc.online_status = payload.online_status
        doc.status_ts = statusTs
    end
end

redis.call('HSET', KEYS[1], ARGV[1], cjson.encode(doc))
redis.call('EXPIRE', KEYS[1], ttlSec)
return 1
LUA;

    private const LUA_UPDATE_STATUS = <<<'LUA'
local raw = redis.call('HGET', KEYS[1], ARGV[1])
local doc = {}
if raw and raw ~= '' then
    local ok, decoded = pcall(cjson.decode, raw)
    if ok and type(decoded) == 'table' then
        doc = decoded
    end
end

local payload = cjson.decode(ARGV[2])
local ttlSec = tonumber(ARGV[3]) or 86400
local statusTs = tonumber(payload.status_ts) or 0
local prevStatusTs = tonumber(doc.status_ts) or 0

if statusTs >= prevStatusTs then
    doc.device_id = payload.device_id or doc.device_id
    doc.online_status = payload.online_status
    doc.status_ts = statusTs
    redis.call('HSET', KEYS[1], ARGV[1], cjson.encode(doc))
    redis.call('EXPIRE', KEYS[1], ttlSec)
    return 1
end
return 0
LUA;

    public function pushPoint(
        string $canonicalDeviceId,
        array $point,
        string $source = 'howen_ws',
        string $hashKey = self::HASH_KEY
    ): bool {
        $normalized = $this->normalizePoint($point);
        if ($normalized === null || $canonicalDeviceId === '') {
            return false;
        }

        return $this->pushBatch([$canonicalDeviceId => [$normalized]], $source, $hashKey);
    }

    /**
     * Simpan batch posisi ke Redis secara atomik (Lua + pipeline).
     *
     * @param array<string, array<int, array<string, mixed>>> $pointsByDevice
     */
    public function pushBatch(
        array $pointsByDevice,
        string $source = 'rest',
        string $hashKey = self::HASH_KEY
    ): bool {
        if (empty($pointsByDevice)) {
            return false;
        }

        $nowTs = time();
        $prepared = [];

        foreach ($pointsByDevice as $deviceId => $rawPoints) {
            $cid = trim((string) $deviceId);
            if ($cid === '' || empty($rawPoints)) {
                continue;
            }

            $byTs = [];
            foreach ($rawPoints as $pt) {
                $norm = $this->normalizePoint($pt);
                if ($norm !== null) {
                    $byTs[$norm['ts']] = $norm;
                }
            }

            if (empty($byTs)) {
                continue;
            }

            ksort($byTs);
            if (count($byTs) > self::MAX_TRAIL_POINTS) {
                $byTs = array_slice($byTs, -self::MAX_TRAIL_POINTS, null, true);
            }

            $prepared[$cid] = json_encode([
                'device_id'   => $cid,
                'source'      => $source,
                'received_ts' => $nowTs,
                'points'      => array_values($byTs),
            ]);
        }

        if (empty($prepared)) {
            return false;
        }

        try {
            $redis = Redis::connection('default');

            if (count($prepared) === 1) {
                $cid = array_key_first($prepared);
                $redis->eval(
                    self::LUA_UPSERT_POSITION,
                    1,
                    $hashKey,
                    (string) $cid,
                    $prepared[$cid],
                    self::MAX_TRAIL_POINTS,
                    self::TRAIL_MAX_AGE_SEC,
                    self::KEY_TTL_SEC
                );
                return true;
            }

            $redis->pipeline(function ($pipe) use ($prepared, $hashKey) {
                foreach ($prepared as $cid => $json) {
                    $pipe->eval(
                        self::LUA_UPSERT_POSITION,
                        1,
                        $hashKey,
                        (string) $cid,
                        $json,
                        self::MAX_TRAIL_POINTS,
                        self::TRAIL_MAX_AGE_SEC,
                        self::KEY_TTL_SEC
                    );
                }
            });

            return true;
        } catch (\Throwable $e) {
            $this->logThrottledWarning('pushBatch', $e->getMessage());
            return false;
        }
    }

    public function updateOnlineStatus(
        string $canonicalDeviceId,
        string $onlineStatus,
        ?int $statusTs = null,
        string $hashKey = self::HASH_KEY
    ): bool {
        $cid = trim($canonicalDeviceId);
        if ($cid === '' || $onlineStatus === '') {
            return false;
        }

        $json = json_encode([
            'device_id'     => $cid,
            'online_status' => strtoupper($onlineStatus),
            'status_ts'     => $statusTs ?? time(),
        ]);

        try {
            Redis::connection('default')->eval(
                self::LUA_UPDATE_STATUS,
                1,
                $hashKey,
                $cid,
                $json,
                self::KEY_TTL_SEC
            );
            return true;
        } catch (\Throwable $e) {
            $this->logThrottledWarning('updateOnlineStatus', $e->getMessage());
            return false;
        }
    }

    /**
     * Ambil posisi live untuk banyak unit sekaligus dengan 1x HMGET.
     *
     * @param  array<int, string> $canonicalDeviceIds
     * @return array<string, array<string, mixed>>
     */
    public function getPositions(array $canonicalDeviceIds, string $hashKey = self::HASH_KEY): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn ($id) => trim((string) $id),
            $canonicalDeviceIds
        ))));

        if (empty($ids)) {
            return [];
        }

        try {
            $rawValues = Redis::connection('default')->hmget($hashKey, $ids);
            if (!is_array($rawValues)) {
                return [];
            }

            $out = [];
            foreach ($ids as $idx => $cid) {
                $raw = $rawValues[$idx] ?? null;
                if (!is_string($raw) || $raw === '') {
                    continue;
                }
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $out[$cid] = $decoded;
                }
            }

            return $out;
        } catch (\Throwable $e) {
            $this->logThrottledWarning('getPositions', $e->getMessage());
            return [];
        }
    }

    private function normalizePoint(array $point): ?array
    {
        $lat = isset($point['lat']) ? (float) $point['lat'] : 0.0;
        $lng = isset($point['lng']) ? (float) $point['lng'] : 0.0;
        if (abs($lat) < 0.05 || abs($lng) < 50.0) {
            return null;
        }

        $gpsTime = isset($point['gps_time']) ? trim((string) $point['gps_time']) : '';
        $tz = config('app.timezone', 'Asia/Makassar');
        if (isset($point['ts'])) {
            $ts = (int) $point['ts'];
        } elseif ($gpsTime !== '') {
            try {
                $ts = Carbon::parse($gpsTime, $tz)->timestamp;
            } catch (\Throwable $e) {
                $ts = (int) strtotime($gpsTime);
            }
        } else {
            $ts = 0;
        }
        if ($ts <= 0) {
            return null;
        }

        if ($gpsTime === '') {
            $gpsTime = date('Y-m-d H:i:s', $ts);
        }

        $speed = isset($point['speed']) ? round((float) $point['speed'], 1) : 0.0;
        $dir = isset($point['direction']) ? (int) $point['direction'] : 0;

        return [
            'lat'       => round($lat, 7),
            'lng'       => round($lng, 7),
            'speed'     => $speed,
            'direction' => $dir,
            'acc_state' => isset($point['acc_state']) ? (int) $point['acc_state'] : null,
            'mode'      => isset($point['mode']) ? (int) $point['mode'] : null,
            'precision' => isset($point['precision']) ? (int) $point['precision'] : null,
            'gps_time'  => $gpsTime,
            'gps_ts'    => $ts,
            'time'      => substr($gpsTime, 11, 8) ?: date('H:i:s', $ts),
            'ts'        => $ts,
        ];
    }

    private function logThrottledWarning(string $op, string $message): void
    {
        static $lastLogged = [];
        $now = time();
        if (($lastLogged[$op] ?? 0) + 60 <= $now) {
            $lastLogged[$op] = $now;
            Log::warning("[LivePositionCacheService::{$op}] Redis fallback active: {$message}");
        }
    }
}
