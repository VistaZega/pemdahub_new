<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Kirim push notification ke seluruh device aktif milik user.
     * Mendukung FCM HTTP v1 (Service Account JSON) dan fallback Legacy Server Key.
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = []): bool
    {
        $credentials = $this->loadServiceAccountCredentials();
        $serverKey = config('services.firebase.server_key');
        if (!$credentials && empty($serverKey)) {
            return false;
        }

        $tokens = DB::table('device_tokens')
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->pluck('device_token')
            ->toArray();

        if (empty($tokens)) {
            return false;
        }

        if ($credentials) {
            return $this->sendViaHttpV1($tokens, $title, $body, $data, $credentials);
        }

        return $this->sendViaLegacy($tokens, $title, $body, $data, $serverKey);
    }

    /**
     * Kirim push notification massal ke FCM Topic (misal: all_users, role_siswa, school_1).
     */
    public function sendToTopic(string $topic, string $title, string $body, array $data = []): bool
    {
        $credentials = $this->loadServiceAccountCredentials();
        if (!$credentials) {
            return false;
        }

        $accessToken = $this->getAccessToken($credentials);
        if (!$accessToken) {
            return false;
        }

        $projectId = config('services.firebase.project_id') ?: ($credentials['project_id'] ?? '');
        if (empty($projectId)) {
            return false;
        }

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $stringData = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $data);
        $channelId = $this->resolveChannelId($data['type'] ?? 'info');

        $payload = [
            'message' => [
                'topic' => $topic,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'channel_id' => $channelId,
                        'sound' => 'default',
                    ],
                ],
            ],
        ];

        if (!empty($stringData)) {
            $payload['message']['data'] = $stringData;
        }

        $response = Http::withToken($accessToken)->timeout(10)->post($endpoint, $payload);
        if (!$response->successful()) {
            Log::error('FCM v1 Topic Send Error: ' . $response->body());
            return false;
        }

        return true;
    }

    protected function resolveChannelId(string $type): string
    {
        return match ($type) {
            'attendance' => 'pembdahub_attendance',
            'assignment', 'grade', 'cbt', 'lms' => 'pembdahub_academic',
            'live', 'meeting' => 'pembdahub_live',
            'foundation', 'alert', 'bill' => 'pembdahub_foundation',
            default => 'pembdahub_default',
        };
    }

    /**
     * Kirim notifikasi menggunakan FCM HTTP v1 API (OAuth2 Service Account).
     */
    protected function sendViaHttpV1(array $tokens, string $title, string $body, array $data, array $credentials): bool
    {
        $accessToken = $this->getAccessToken($credentials);
        if (!$accessToken) {
            return false;
        }

        $projectId = config('services.firebase.project_id') ?: ($credentials['project_id'] ?? '');
        if (empty($projectId)) {
            Log::warning('FCM project_id tidak ditemukan.');
            return false;
        }

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $stringData = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $data);
        $successCount = 0;

        foreach ($tokens as $token) {
            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'android' => [
                        'priority' => 'HIGH',
                        'notification' => [
                            'channel_id' => $this->resolveChannelId($data['type'] ?? 'info'),
                            'sound' => 'default',
                        ],
                    ],
                ],
            ];

            if (!empty($stringData)) {
                $payload['message']['data'] = $stringData;
            }

            $response = Http::withToken($accessToken)->post($endpoint, $payload);

            if ($response->successful()) {
                $successCount++;
            } else {
                $errorBody = $response->body();
                Log::error('FCM v1 Send Error: ' . $errorBody);
                if (str_contains($errorBody, 'UNREGISTERED') || str_contains($errorBody, 'INVALID_ARGUMENT')) {
                    $this->deactivateToken($token);
                }
            }
        }

        return $successCount > 0;
    }

    /**
     * Fallback Legacy FCM API (deprecated by Google, dipertahankan untuk kompatibilitas).
     */
    protected function sendViaLegacy(array $tokens, string $title, string $body, array $data, string $serverKey): bool
    {
        $successCount = 0;

        foreach ($tokens as $token) {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $data,
            ]);

            if ($response->successful()) {
                $successCount++;
            } else {
                Log::error('FCM Legacy Send Error: ' . $response->body());
            }
        }

        return $successCount > 0;
    }

    /**
     * Muat file Service Account JSON Firebase jika tersedia dan valid.
     */
    protected function loadServiceAccountCredentials(): ?array
    {
        $path = config('services.firebase.credentials');
        if (empty($path) || !is_file($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);
        if (!is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            return null;
        }

        return $json;
    }

    /**
     * Dapatkan OAuth2 Access Token dari Google menggunakan JWT RS256 (tanpa package tambahan).
     */
    protected function getAccessToken(array $credentials): ?string
    {
        $cacheKey = 'fcm_oauth2_access_token_' . md5($credentials['client_email']);

        return Cache::remember($cacheKey, 3000, function () use ($credentials) {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signature = '';
            $signed = openssl_sign("{$header}.{$claims}", $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
            if (!$signed) {
                Log::error('FCM JWT signing failed.');
                return null;
            }

            $jwt = "{$header}.{$claims}." . $this->base64UrlEncode($signature);

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (!$response->successful()) {
                Log::error('FCM OAuth2 Token Error: ' . $response->body());
                return null;
            }

            return $response->json('access_token');
        });
    }

    protected function deactivateToken(string $token): void
    {
        DB::table('device_tokens')
            ->where('device_token', $token)
            ->update(['is_active' => false, 'updated_at' => now()]);
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
