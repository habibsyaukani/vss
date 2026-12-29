<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Services\VssAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class InternalVideoController extends Controller
{
    /**
     * Kembalikan token sesi Howen VSS yang sedang aktif untuk Live Video G-FAST
     * tanpa memaksa login ulang (agar sesi WebSocket 10090 tidak tertendang)
     * dan tanpa menulis file video apa pun ke disk.
     */
    public function session(Request $request): JsonResponse
    {
        $expectedToken = (string) config('services.gfast.internal_token', '');
        $providedToken = (string) $request->header('X-Internal-Token', '');

        if ($expectedToken === '' || $providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $deviceId = trim((string) $request->query('device_id', ''));
        if ($deviceId === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'device_id is required',
            ], 422);
        }

        $token = $this->resolveExistingHowenToken();
        if ($token === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'Howen VSS session token unavailable',
            ], 503);
        }

        $apiUrl = rtrim((string) config('vss.howen_api_url', ''), '/');
        if ($apiUrl === '') {
            $apiUrl = rtrim((string) config('vss.base_url', 'https://vss.ptdigital.co.id'), '/') . '/vss';
        }

        return response()->json([
            'ok'        => true,
            'device_id' => $deviceId,
            'api_url'   => $apiUrl,
            'token'     => $token,
            'channels'  => [1, 2, 3],
            'buffer_ms' => 2000,
        ]);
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
