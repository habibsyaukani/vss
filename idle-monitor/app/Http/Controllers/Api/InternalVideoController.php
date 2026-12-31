<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Device;
use App\Services\TracksolidApiService;
use App\Services\VssAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class InternalVideoController extends Controller
{
    /**
     * Kembalikan sesi Live Video untuk G-FAST:
     * - Howen VSS: kembalikan token aktif dari Redis/DB tanpa login ulang (hindari kick 10090)
     * - Tracksolid Pro: panggil jimi.device.live.page.url memakai access_token yang sudah di-cache
     * Tanpa menyimpan file video ke disk (0 byte storage).
     */
    public function session(Request $request, TracksolidApiService $tracksolidApi): JsonResponse
    {
        $expectedToken = (string) config('services.gfast.internal_token', '');
        $providedToken = (string) $request->header('X-Internal-Token', '');

        if ($expectedToken === '' || $providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'ok'      => false,
                'error'   => 'Forbidden',
                'message' => 'Forbidden',
            ], 403);
        }

        $deviceId = trim((string) $request->query('device_id', ''));
        if ($deviceId === '') {
            return response()->json([
                'ok'      => false,
                'error'   => 'device_id wajib diisi.',
                'message' => 'device_id is required',
            ], 422);
        }

        $imeiParam = trim((string) $request->query('imei', ''));
        $providerParam = strtolower(trim((string) $request->query('provider', '')));

        if ($providerParam !== '' && !in_array($providerParam, ['howen', 'tracksolid'], true)) {
            return response()->json([
                'ok'      => false,
                'error'   => 'Parameter provider harus bernilai howen atau tracksolid.',
                'message' => 'Invalid provider parameter',
            ], 422);
        }

        $device = $this->findDevice($deviceId, $imeiParam);
        $provider = $providerParam !== ''
            ? $providerParam
            : $this->detectProvider($deviceId, $device, $imeiParam);

        if ($provider === 'tracksolid') {
            return $this->handleTracksolidSession($deviceId, $imeiParam, $device, $tracksolidApi);
        }

        return $this->handleHowenSession($deviceId);
    }

    private function handleHowenSession(string $deviceId): JsonResponse
    {
        $token = $this->resolveExistingHowenToken();
        if ($token === '') {
            return response()->json([
                'ok'      => false,
                'error'   => 'Token sesi Howen VSS belum tersedia.',
                'message' => 'Howen VSS session token unavailable',
            ], 503);
        }

        $apiUrl = rtrim((string) config('vss.howen_api_url', ''), '/');
        if ($apiUrl === '') {
            $apiUrl = rtrim((string) config('vss.base_url', 'https://vss.ptdigital.co.id'), '/') . '/vss';
        }

        return response()->json([
            'ok'        => true,
            'provider'  => 'howen',
            'device_id' => $deviceId,
            'api_url'   => $apiUrl,
            'token'     => $token,
            'channels'  => [1, 2, 3],
            'buffer_ms' => 2000,
        ]);
    }

    private function handleTracksolidSession(
        string $deviceId,
        string $imeiParam,
        ?Device $device,
        TracksolidApiService $tracksolidApi
    ): JsonResponse {
        $imei = $this->resolveTracksolidImei($deviceId, $imeiParam, $device);
        if ($imei === '') {
            return response()->json([
                'ok'       => false,
                'provider' => 'tracksolid',
                'error'    => 'IMEI perangkat Tracksolid tidak ditemukan di master unit.',
            ], 422);
        }

        $params = [
            'imei'  => $imei,
            'type'  => '1', // real-time live video
            'voice' => '1', // enable audio
        ];

        $response = $tracksolidApi->callApi('jimi.device.live.page.url', $params);

        // Refresh 1x hanya jika token di cache ternyata ditolak server Tracksolid (code 1004)
        if (!($response['success'] ?? false) && (int) ($response['code'] ?? 0) === 1004) {
            Cache::forget('tracksolid_access_token');
            $response = $tracksolidApi->callApi('jimi.device.live.page.url', $params);
        }

        $result = $response['result'] ?? null;
        if (is_string($result)) {
            $decoded = json_decode($result, true);
            if (is_array($decoded)) {
                $result = $decoded;
            }
        }

        $urlCamera = is_array($result)
            ? trim((string) ($result['UrlCamera'] ?? $result['urlCamera'] ?? $result['url'] ?? ''))
            : '';

        if (($response['success'] ?? false) && $urlCamera !== '') {
            return response()->json([
                'ok'        => true,
                'provider'  => 'tracksolid',
                'device_id' => $deviceId,
                'imei'      => $imei,
                'url'       => $urlCamera,
            ]);
        }

        $code = (int) ($response['code'] ?? -1);
        $rawMsg = (string) ($response['message'] ?? '');

        Log::warning('[InternalVideo] Tracksolid live.page.url unavailable', [
            'device_id' => $deviceId,
            'imei'      => $imei,
            'code'      => $code,
            'message'   => $rawMsg,
        ]);

        if (str_contains($rawMsg, 'HTTP Request Failed') || $rawMsg === 'Failed to get access token') {
            return response()->json([
                'ok'       => false,
                'provider' => 'tracksolid',
                'error'    => 'Gagal menghubungi layanan live video Tracksolid Pro. Silakan coba beberapa saat lagi.',
            ], 503);
        }

        $errorMsg = ($code === 228 || str_contains(strtolower($rawMsg), 'offline'))
            ? 'Unit Tracksolid sedang offline atau tidak terhubung ke jaringan.'
            : 'Unit Tracksolid sedang offline atau perangkat bukan tipe dashcam berkamera.';

        return response()->json([
            'ok'       => false,
            'provider' => 'tracksolid',
            'error'    => $errorMsg,
        ], 422);
    }

    private function findDevice(string $deviceId, string $imeiParam): ?Device
    {
        $device = Device::where('device_id', $deviceId)->first();
        if (!$device && $imeiParam !== '') {
            $device = Device::where('imei', $imeiParam)->first();
        }
        if (!$device && preg_match('/^[0-9]{15,}$/', $deviceId) === 1) {
            $device = Device::where('imei', $deviceId)->first();
        }

        return $device;
    }

    private function detectProvider(string $deviceId, ?Device $device, string $imeiParam = ''): string
    {
        $canonicalId = $device ? trim((string) $device->device_id) : $deviceId;
        if (preg_match('/^[0-9]{15,}$/', $canonicalId) === 1) {
            return 'tracksolid';
        }
        if (!$device && preg_match('/^[0-9]{15,}$/', $imeiParam) === 1) {
            return 'tracksolid';
        }

        return 'howen';
    }

    private function resolveTracksolidImei(string $deviceId, string $imeiParam, ?Device $device): string
    {
        if ($imeiParam !== '') {
            return $imeiParam;
        }

        if ($device) {
            $dbImei = trim((string) ($device->imei ?? ''));
            if ($dbImei !== '') {
                return $dbImei;
            }
            $dbDevId = trim((string) ($device->device_id ?? ''));
            if (preg_match('/^[0-9]{15,}$/', $dbDevId) === 1) {
                return $dbDevId;
            }
        }

        return preg_match('/^[0-9]{15,}$/', $deviceId) === 1 ? $deviceId : '';
    }

    /**
     * Prioritaskan token yang sudah aktif di Redis/DB agar tidak memicu login ganda (10090).
     */
    private function resolveExistingHowenToken(): string
    {
        $cachedAuth = Cache::get('vss_auth_data');
        if (is_array($cachedAuth) && !empty($cachedAuth['token'])) {
            return (string) $cachedAuth['token'];
        }

        $cachedHowen = Cache::get('howen_token');
        if (is_string($cachedHowen) && $cachedHowen !== '') {
            return $cachedHowen;
        }

        try {
            $dbToken = ApiToken::where('expires_at', '>', now())
                ->whereNotNull('pid')
                ->where('pid', '!=', '')
                ->orderByDesc('expires_at')
                ->value('token');

            if (is_string($dbToken) && $dbToken !== '') {
                return $dbToken;
            }
        } catch (\Throwable $e) {
            Log::warning('[InternalVideo] Failed reading ApiToken fallback: ' . $e->getMessage());
        }

        try {
            $authData = app(VssAuthService::class)->getAuthData();
            return (string) ($authData['token'] ?? '');
        } catch (\Throwable $e) {
            Log::warning('[InternalVideo] Failed obtaining Howen token via VssAuthService: ' . $e->getMessage());
            return '';
        }
    }
}
