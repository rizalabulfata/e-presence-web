<?php

namespace App\Domain\Notification\Services;

use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Models\NotificationLog;
use App\Domain\Notification\Models\PushToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushNotificationService implements PushNotificationService
{
    /**
     * Send a single push notification via FCM or Mock logger fallback.
     */
    public function send(PushToken $token, string $title, string $body, array $data = []): bool
    {
        if (! $token->is_active) {
            return false;
        }

        $fcmApiKey = config('services.fcm.key');

        $isSuccess = true;
        $errorMessage = null;
        $fcmMessageId = null;

        if ($fcmApiKey) {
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
                        $isSuccess = false;
                        $error = $json['results'][0]['error'] ?? 'Unknown FCM error';
                        $errorMessage = $error;

                        if (in_array($error, ['NotRegistered', 'InvalidRegistration', 'MismatchSenderId'], true)) {
                            // Prune dead token
                            $token->update(['is_active' => false]);
                        }
                    } else {
                        $fcmMessageId = $json['results'][0]['message_id'] ?? null;
                    }
                } else {
                    $isSuccess = false;
                    $errorMessage = $response->body();
                }
            } catch (\Throwable $e) {
                $isSuccess = false;
                $errorMessage = $e->getMessage();
            }
        } else {
            // Local dev/testing fallback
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
}
