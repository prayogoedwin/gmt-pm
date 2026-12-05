<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FcmClient
{
    /**
     * @return array{devices: int, sent: int, failed: int, reason: string|null}
     */
    public function sendToUser(User $user, Notification $notification): array
    {
        $credentials = $this->credentials();

        if ($credentials === null) {
            return ['devices' => 0, 'sent' => 0, 'failed' => 0, 'reason' => 'credentials'];
        }

        $tokens = DeviceToken::query()
            ->where('user_id', $user->id)
            ->pluck('token');

        if ($tokens->isEmpty()) {
            return ['devices' => 0, 'sent' => 0, 'failed' => 0, 'reason' => 'device'];
        }

        $sent = 0;
        $failed = 0;

        foreach ($tokens as $token) {
            if ($this->send($credentials, $token, $notification)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'devices' => $tokens->count(),
            'sent' => $sent,
            'failed' => $failed,
            'reason' => $sent > 0 ? null : 'failed',
        ];
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function send(array $credentials, string $deviceToken, Notification $notification): bool
    {
        try {
            $accessToken = $this->accessToken($credentials);
            $data = [
                'notification_id' => (string) $notification->id,
                'type' => (string) $notification->type,
                'ticket_id' => (string) ($notification->data['ticket_id'] ?? ''),
                'url' => (string) ($notification->data['url'] ?? ''),
            ];

            $response = Http::withToken($accessToken)
                ->timeout(8)
                ->post('https://fcm.googleapis.com/v1/projects/'.$credentials['project_id'].'/messages:send', [
                    'message' => [
                        'token' => $deviceToken,
                        'notification' => [
                            'title' => $notification->title,
                            'body' => $notification->message,
                        ],
                        'data' => $data,
                    ],
                ]);

            if ($response->successful()) {
                return true;
            }

            $error = $response->json('error.details.0.errorCode') ?? $response->json('error.status');
            if (in_array($error, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                DeviceToken::query()->where('token', $deviceToken)->delete();
            }

            Log::warning('FCM send rejected', ['status' => $response->status(), 'error' => $error]);

            return false;
        } catch (Throwable $exception) {
            Log::warning('FCM send failed: '.$exception->getMessage());

            return false;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function credentials(): ?array
    {
        $path = config('services.fcm.credentials');

        if (! is_string($path) || $path === '' || ! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded) || empty($decoded['project_id']) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            return null;
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function accessToken(array $credentials): string
    {
        return Cache::remember('fcm.access_token', now()->addMinutes(50), function () use ($credentials) {
            $now = time();
            $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
            $claim = $this->base64Url(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ], JSON_THROW_ON_ERROR));

            $privateKey = openssl_pkey_get_private($credentials['private_key']);
            if ($privateKey === false) {
                throw new \RuntimeException('FCM private key is invalid.');
            }

            $signature = '';
            openssl_sign($header.'.'.$claim, $signature, $privateKey, OPENSSL_ALGO_SHA256);

            $jwt = $header.'.'.$claim.'.'.$this->base64Url($signature);
            $response = Http::asForm()->timeout(8)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            $token = $response->json('access_token');
            if (! is_string($token) || $token === '') {
                throw new \RuntimeException('FCM access token was not returned.');
            }

            return $token;
        });
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
