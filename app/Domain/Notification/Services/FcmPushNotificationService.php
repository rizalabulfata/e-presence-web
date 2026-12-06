<?php

namespace App\Domain\Notification\Services;

use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Models\NotificationLog;
use App\Domain\Notification\Models\PushToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FcmPushNotificationService implements PushNotificationService
{
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';

    /**
     * Send a single push notification via FCM HTTP v1 API, legacy FCM key, or local mock logger.
     */
    public function send(PushToken $token, string $title, string $body, array $data = []): bool
    {
        if (! $token->is_active) {
            return false;
        }

        $serviceAccount = $this->resolveServiceAccount();
        $fcmApiKey = config('services.fcm.key');

        $isSuccess = true;
        $errorMessage = null;
        $fcmMessageId = null;

        if ($serviceAccount !== null) {
            [$isSuccess, $fcmMessageId, $errorMessage] = $this->sendViaHttpV1($serviceAccount, $token, $title, $body, $data);
        } elseif ($fcmApiKey) {
            [$isSuccess, $fcmMessageId, $errorMessage] = $this->sendViaLegacyApi((string) $fcmApiKey, $token, $title, $body, $data);
        } else {
            // Local dev/testing fallback when Firebase credentials are not configured
            Log::info("FCM Push [{$token->platform}] to {$token->token}: '{$title}' - '{$body}'", $data);
            $fcmMessageId = 'mock_fcm_'.uniqid();
        }

        NotificationLog::create([
            'school_id' => $token->school_id,
            'push_token_id' => $token->id,
            'recipient_type' => $token->tokenable_type,
            'recipient_id' => $token->tokenable_id,
            'title' => $title,
            'body' => $body,
            'payload' => $data,
            'status' => $isSuccess ? 'sent' : 'failed',
            'fcm_message_id' => $fcmMessageId,
            'error_message' => $errorMessage,
            'sent_at' => $isSuccess ? now() : null,
        ]);

        if ($isSuccess) {
            $token->update(['last_used_at' => now()]);
        }

        return $isSuccess;
    }

    /**
     * Send push notification to multiple tokens.
     */
    public function sendMultiple(Collection $tokens, string $title, string $body, array $data = []): int
    {
        $sentCount = 0;

        foreach ($tokens as $token) {
            if ($this->send($token, $title, $body, $data)) {
                $sentCount++;
            }
        }

        return $sentCount;
    }

    /**
     * Send notification using Firebase Cloud Messaging HTTP v1 API.
     *
     * @param  array<string, mixed>  $serviceAccount
     * @param  array<string, mixed>  $data
     * @return array{0: bool, 1: ?string, 2: ?string}
     */
    protected function sendViaHttpV1(array $serviceAccount, PushToken $token, string $title, string $body, array $data): array
    {
        $projectId = (string) (config('services.fcm.project_id') ?: ($serviceAccount['project_id'] ?? ''));

        if ($projectId === '') {
            return [false, null, 'Firebase project_id is missing from credentials/config.'];
        }

        try {
            $accessToken = $this->getAccessToken($serviceAccount);
            if ($accessToken === null) {
                return [false, null, 'Unable to obtain Google OAuth2 access token for FCM HTTP v1.'];
            }

            $stringData = [];
            foreach ($data as $k => $v) {
                $stringData[(string) $k] = is_scalar($v) ? (string) $v : (json_encode($v) ?: '');
            }

            $response = Http::withToken($accessToken)
                ->timeout(8)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $token->token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => $stringData,
                        'android' => [
                            'priority' => 'HIGH',
                            'notification' => [
                                'channel_id' => 'schoolabsen_default',
                                'sound' => 'default',
                            ],
                        ],
                    ],
                ]);

            if ($response->successful()) {
                return [true, $response->json('name'), null];
            }

            $errorBody = $response->json();
            $errorStatus = (string) ($errorBody['error']['status'] ?? '');
            $errorDetails = json_encode($errorBody['error']['details'] ?? []);
            $message = (string) ($errorBody['error']['message'] ?? $response->body());

            if (
                $response->status() === 404
                || str_contains((string) $errorDetails, 'UNREGISTERED')
                || in_array($errorStatus, ['NOT_FOUND', 'UNREGISTERED'], true)
            ) {
                $token->update(['is_active' => false]);
            }

            return [false, null, $message];
        } catch (Throwable $e) {
            return [false, null, $e->getMessage()];
        }
    }

    /**
     * Legacy FCM HTTP API fallback (for older server keys if explicitly configured).
     *
     * @param  array<string, mixed>  $data
     * @return array{0: bool, 1: ?string, 2: ?string}
     */
    protected function sendViaLegacyApi(string $fcmApiKey, PushToken $token, string $title, string $body, array $data): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'key='.$fcmApiKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $token->token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                    'sound' => 'default',
                ],
                'data' => array_map('strval', $data),
            ]);

            if ($response->successful()) {
                $json = $response->json();
                if (($json['failure'] ?? 0) > 0) {
                    $error = (string) ($json['results'][0]['error'] ?? 'Unknown FCM error');

                    if (in_array($error, ['NotRegistered', 'InvalidRegistration', 'MismatchSenderId'], true)) {
                        $token->update(['is_active' => false]);
                    }

                    return [false, null, $error];
                }

                return [true, $json['results'][0]['message_id'] ?? null, null];
            }

            return [false, null, $response->body()];
        } catch (Throwable $e) {
            return [false, null, $e->getMessage()];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function resolveServiceAccount(): ?array
    {
        $configured = config('services.fcm.credentials');
        if (! is_string($configured) || trim($configured) === '') {
            $defaultPath = storage_path('app/firebase-credentials.json');
            if (! is_file($defaultPath)) {
                return null;
            }
            $configured = $defaultPath;
        }

        $raw = str_starts_with(ltrim($configured), '{')
            ? $configured
            : (is_file($configured) ? file_get_contents($configured) : null);

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            return null;
        }

        return $decoded;
    }

    /**
     * Exchange a signed JWT for a Google OAuth2 access token (cached for 50 minutes).
     *
     * @param  array<string, mixed>  $serviceAccount
     */
    protected function getAccessToken(array $serviceAccount): ?string
    {
        $cacheKey = 'fcm_oauth_token:'.md5((string) $serviceAccount['client_email']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($serviceAccount): ?string {
            $now = time();
            $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode((string) json_encode([
                'iss' => $serviceAccount['client_email'],
                'scope' => self::FCM_SCOPE,
                'aud' => self::OAUTH_TOKEN_URL,
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claims}";
            $signature = '';
            $signed = openssl_sign($signingInput, $signature, (string) $serviceAccount['private_key'], OPENSSL_ALGO_SHA256);

            if (! $signed) {
                return null;
            }

            $jwt = $signingInput.'.'.$this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout(8)
                ->post(self::OAUTH_TOKEN_URL, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (! $response->successful()) {
                return null;
            }

            return $response->json('access_token');
        });
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
