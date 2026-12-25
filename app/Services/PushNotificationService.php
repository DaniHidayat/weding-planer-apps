<?php

namespace App\Services;

use App\Support\FirebaseConfig;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PushNotificationService
{
    public function send(
        string $title,
        string $body,
        array $userIds,
        string $targetType,
        ?string $targetUserId = null,
        ?string $targetCityId = null,
        ?string $sentBy = null,
    ): object {
        $userIds = array_values(array_unique(array_filter($userIds)));
        $now = now();
        $notificationId = (string) Str::uuid();

        DB::table('push_notifications')->insert([
            'id' => $notificationId,
            'title' => $title,
            'body' => $body,
            'target_type' => $targetType,
            'target_user_id' => $targetUserId,
            'target_city_id' => $targetCityId,
            'sent_by' => $sentBy,
            'recipients_count' => count($userIds),
            'sent_count' => 0,
            'failed_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($userIds !== []) {
            $recipientRows = array_map(fn (string $userId): array => [
                'notification_id' => $notificationId,
                'user_id' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ], $userIds);
            DB::table('push_notification_recipients')->insert($recipientRows);
        }

        $tokens = $userIds === []
            ? []
            : DB::table('user_push_tokens')
                ->whereIn('user_id', $userIds)
                ->pluck('token')
                ->unique()
                ->values()
                ->all();

        [$sent, $failed] = $this->sendToTokens($tokens, $title, $body);

        DB::table('push_notifications')
            ->where('id', $notificationId)
            ->update([
                'sent_count' => $sent,
                'failed_count' => $failed,
                'updated_at' => now(),
            ]);

        return DB::table('push_notifications')->where('id', $notificationId)->first();
    }

    /**
     * @param  array<int, string>  $tokens
     * @return array{0: int, 1: int}
     */
    private function sendToTokens(array $tokens, string $title, string $body): array
    {
        if ($tokens === []) {
            return [0, 0];
        }

        $settings = FirebaseConfig::settings();
        $serviceAccount = FirebaseConfig::serviceAccount($settings);
        $serverKey = FirebaseConfig::serverKey($settings);

        if ($serviceAccount !== null) {
            return $this->sendHttpV1($tokens, $title, $body, $serviceAccount);
        }

        if ($serverKey !== '') {
            return $this->sendLegacy($tokens, $title, $body, $serverKey);
        }

        return [0, 0];
    }

    private function sendHttpV1(array $tokens, string $title, string $body, array $serviceAccount): array
    {
        $accessToken = $this->accessToken($serviceAccount);
        if ($accessToken === null) {
            return [0, count($tokens)];
        }

        $projectId = $serviceAccount['project_id'];
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $sent = 0;
        $failed = 0;

        foreach ($tokens as $token) {
            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->timeout(10)
                    ->post($url, [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => [
                                'click_action' => '/dashboard',
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    $sent++;
                } else {
                    $failed++;
                    if ($response->status() === 404 || $response->status() === 400) {
                        DB::table('user_push_tokens')->where('token', $token)->delete();
                    }
                }
            } catch (\Throwable) {
                $failed++;
            }
        }

        return [$sent, $failed];
    }

    private function sendLegacy(array $tokens, string $title, string $body, string $serverKey): array
    {
        $sent = 0;
        $failed = 0;

        foreach ($tokens as $token) {
            try {
                $response = Http::withHeaders(['Authorization' => 'key='.$serverKey])
                    ->acceptJson()
                    ->timeout(10)
                    ->post('https://fcm.googleapis.com/fcm/send', [
                        'to' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => [
                            'click_action' => '/dashboard',
                        ],
                    ]);

                if ($response->successful() && (int) $response->json('success', 0) > 0) {
                    $sent++;
                } else {
                    $failed++;
                }
            } catch (\Throwable) {
                $failed++;
            }
        }

        return [$sent, $failed];
    }

    private function accessToken(array $serviceAccount): ?string
    {
        $cacheKey = 'fcm_access_token_'.md5($serviceAccount['client_email'].$serviceAccount['project_id']);

        return Cache::remember($cacheKey, Carbon::now()->addMinutes(50), function () use ($serviceAccount): ?string {
            $now = time();
            $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode((string) json_encode([
                'iss' => $serviceAccount['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));
            $unsigned = $header.'.'.$claims;
            $signature = '';
            $signed = openssl_sign($unsigned, $signature, $serviceAccount['private_key'], OPENSSL_ALGO_SHA256);
            if (! $signed) {
                return null;
            }
            $jwt = $unsigned.'.'.$this->base64UrlEncode($signature);

            try {
                $response = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);
            } catch (\Throwable) {
                return null;
            }

            return $response->successful() ? $response->json('access_token') : null;
        });
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
