<?php

namespace App\Services\Notifications;

use App\Models\DeviceToken;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Firebase Cloud Messaging HTTP v1 sender.
 *
 * Stays dormant (logs a skip) until FCM_PROJECT_ID and FCM_SERVICE_ACCOUNT
 * (path or inline JSON of a service-account key) are configured.
 */
class PushSender
{
    /** Must match the channel the Flutter app registers on Android. */
    public const ANDROID_CHANNEL_ID = 'maggadit_attendance';

    public function configured(): bool
    {
        return $this->projectId() !== null && $this->serviceAccount() !== null;
    }

    /**
     * @param  Collection<int, DeviceToken>  $tokens
     * @param  array<string, string>  $data
     * @return int number of accepted messages
     */
    public function send(Collection $tokens, string $title, string $body, array $data = []): int
    {
        if ($tokens->isEmpty()) {
            return 0;
        }

        if (! $this->configured()) {
            Log::info('push.skipped.not_configured', ['tokens' => $tokens->count(), 'title' => $title]);

            return 0;
        }

        $accessToken = $this->accessToken();

        if ($accessToken === null) {
            return 0;
        }

        $accepted = 0;

        foreach ($tokens as $device) {
            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->post($this->endpoint(), [
                        'message' => [
                            'token' => $device->token,
                            'notification' => ['title' => $title, 'body' => $body],
                            'data' => array_map('strval', $data),
                            'android' => [
                                'priority' => 'high',
                                'notification' => [
                                    // High-importance channel created by the app:
                                    // heads-up banner and lock-screen visibility.
                                    'channel_id' => self::ANDROID_CHANNEL_ID,
                                    'sound' => 'default',
                                    'visibility' => 'PUBLIC',
                                    'notification_priority' => 'PRIORITY_HIGH',
                                ],
                            ],
                            'apns' => [
                                'headers' => [
                                    'apns-priority' => '10',
                                    'apns-push-type' => 'alert',
                                ],
                                'payload' => [
                                    'aps' => [
                                        'sound' => 'default',
                                        'interruption-level' => 'time-sensitive',
                                    ],
                                ],
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    $accepted++;

                    continue;
                }

                $error = (string) ($response->json('error.details.0.errorCode') ?? $response->json('error.status'));

                if (in_array($error, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND'], true)) {
                    $device->delete();
                }

                Log::warning('push.failed', [
                    'device_id' => $device->id,
                    'status' => $response->status(),
                    'error' => $error,
                ]);
            } catch (Throwable $e) {
                Log::warning('push.exception', ['device_id' => $device->id, 'message' => $e->getMessage()]);
            }
        }

        return $accepted;
    }

    private function endpoint(): string
    {
        return 'https://fcm.googleapis.com/v1/projects/'.$this->projectId().'/messages:send';
    }

    private function projectId(): ?string
    {
        $account = $this->serviceAccount();

        return $account['project_id'] ?? config('services.fcm.project_id') ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serviceAccount(): ?array
    {
        $raw = config('services.fcm.service_account');

        if (blank($raw)) {
            return null;
        }

        if (is_array($raw)) {
            return $raw;
        }

        $raw = trim((string) $raw);
        $json = str_starts_with($raw, '{')
            ? $raw
            : (is_file($raw) ? (string) file_get_contents($raw) : '');

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function accessToken(): ?string
    {
        $account = $this->serviceAccount();

        if ($account === null || empty($account['client_email']) || empty($account['private_key'])) {
            Log::warning('push.missing_credentials');

            return null;
        }

        return Cache::remember('fcm.access_token', Carbon::now()->addMinutes(50), function () use ($account): ?string {
            $now = time();

            $segments = [
                $this->base64Url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                $this->base64Url((string) json_encode([
                    'iss' => $account['client_email'],
                    'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                    'aud' => 'https://oauth2.googleapis.com/token',
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];

            $signature = '';
            $signed = openssl_sign(implode('.', $segments), $signature, $account['private_key'], OPENSSL_ALGO_SHA256);

            if (! $signed) {
                Log::error('push.jwt_signing_failed');

                return null;
            }

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments).'.'.$this->base64Url($signature),
            ]);

            if (! $response->successful()) {
                Log::error('push.token_request_failed', ['status' => $response->status()]);

                return null;
            }

            return $response->json('access_token');
        });
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
