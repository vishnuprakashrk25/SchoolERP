<?php

namespace App\Services;

use App\Models\User;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\ClassTeacher;
use App\Models\Notification;
use App\Models\DeviceToken;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

class PushNotificationService
{
    /**
     * Send notification to a single user (In-app + FCM Push)
     */
    public static function sendToUser($userId, string $title, string $body, array $data = [], string $type = 'general', $senderId = null): ?Notification
    {
        if (empty($userId)) {
            return null;
        }

        $notification = Notification::create([
            'user_id'   => $userId,
            'sender_id' => $senderId,
            'title'     => $title,
            'message'   => $body,
            'type'      => $type,
            'data'      => $data,
            'is_read'   => false,
        ]);

        $tokens = DeviceToken::where('user_id', $userId)->pluck('token')->unique()->values()->all();

        if (!empty($tokens)) {
            self::dispatchFcm($tokens, $title, $body, $data, $type);
        }

        return $notification;
    }

    /**
     * Send notification to multiple users (Batched DB insert + single token lookup + non-blocking FCM)
     */
    public static function sendToUsers(array $userIds, string $title, string $body, array $data = [], string $type = 'general', $senderId = null): int
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return 0;
        }

        $now = now()->toDateTimeString();
        $encodedData = json_encode($data);
        $rows = [];

        foreach ($userIds as $userId) {
            $rows[] = [
                'user_id'    => $userId,
                'sender_id'  => $senderId,
                'title'      => $title,
                'message'    => $body,
                'type'       => $type,
                'data'       => $encodedData,
                'is_read'    => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            Notification::insert($chunk);
        }

        $tokens = DeviceToken::whereIn('user_id', $userIds)
            ->pluck('token')
            ->unique()
            ->values()
            ->all();

        if (!empty($tokens)) {
            self::dispatchFcm($tokens, $title, $body, $data, $type);
        }

        return count($userIds);
    }

    /**
     * Resolve all user IDs belonging to a list of role names (deduplicated, zero N+1).
     */
    public static function resolveUserIdsForRoles(array $roleNames): array
    {
        $userIds = [];
        $normalizedNames = array_values(array_unique(array_filter(array_map(fn ($r) => strtolower(trim((string) $r)), $roleNames))));

        if (empty($normalizedNames)) {
            return [];
        }

        // 1. Spatie Roles (case-insensitive match across existing roles)
        try {
            $matchingRoles = Role::whereIn(\DB::raw('LOWER(name)'), $normalizedNames)->pluck('name')->all();
            if (!empty($matchingRoles)) {
                $roleUsers = User::role($matchingRoles)->pluck('id')->all();
                $userIds = array_merge($userIds, $roleUsers);
            }
        } catch (\Throwable $e) {
            // Spatie role lookup fallback
        }

        // 2. Staff table match (Teacher, Admin, Librarian, Warden, Accountant, etc.)
        $staffUserIds = Staff::whereNotNull('user_id')
            ->where(function ($q) use ($normalizedNames) {
                foreach ($normalizedNames as $roleName) {
                    $q->orWhereRaw('LOWER(role) LIKE ?', ["%{$roleName}%"])
                      ->orWhereRaw('LOWER(designation) LIKE ?', ["%{$roleName}%"])
                      ->orWhereRaw('LOWER(category) LIKE ?', ["%{$roleName}%"]);
                }
            })
            ->pluck('user_id')
            ->all();
        $userIds = array_merge($userIds, $staffUserIds);

        // 3. Student role
        if (in_array('student', $normalizedNames, true)) {
            $studentUserIds = Student::whereNotNull('user_id')->pluck('user_id')->all();
            $userIds = array_merge($userIds, $studentUserIds);
        }

        // 4. Parent role
        if (in_array('parent', $normalizedNames, true) || in_array('parents', $normalizedNames, true)) {
            $parentUsers = User::whereNotNull('parent_id')->pluck('id')->all();
            $userIds = array_merge($userIds, $parentUsers);

            $guardianEmails = StudentParent::whereNotNull('guardian_email')
                ->where('guardian_email', '!=', '')
                ->distinct()
                ->pluck('guardian_email')
                ->all();
            if (!empty($guardianEmails)) {
                $emailUserIds = User::whereIn('email', $guardianEmails)->pluck('id')->all();
                $userIds = array_merge($userIds, $emailUserIds);
            }
        }

        return array_values(array_unique(array_filter(array_map('intval', $userIds))));
    }

    /**
     * Send notification to all users having a specific Role
     */
    public static function sendToRole(string $roleName, string $title, string $body, array $data = [], string $type = 'general', $senderId = null): int
    {
        $userIds = self::resolveUserIdsForRoles([$roleName]);
        return self::sendToUsers($userIds, $title, $body, $data, $type, $senderId);
    }

    /**
     * Send notification to multiple roles at once (deduplicated)
     */
    public static function sendToRoles(array $roleNames, string $title, string $body, array $data = [], string $type = 'general', $senderId = null): int
    {
        $userIds = self::resolveUserIdsForRoles($roleNames);
        return self::sendToUsers($userIds, $title, $body, $data, $type, $senderId);
    }

    /**
     * Send notification to all Students & optionally Parents / Teachers of a specific Class and Section
     */
    public static function sendToClassSection(
        $classId,
        $sectionId = null,
        string $title,
        string $body,
        array $data = [],
        string $type = 'general',
        $senderId = null,
        bool $includeParents = true,
        bool $includeTeachers = false
    ): int {
        if (empty($classId)) {
            return 0;
        }

        $query = Student::where('class_id', $classId);
        if (!empty($sectionId)) {
            $query->where('section_id', $sectionId);
        }

        $students = $query->get(['id', 'user_id']);
        $studentIds = $students->pluck('id')->all();
        $userIds = $students->pluck('user_id')->filter()->all();

        if ($includeParents && !empty($studentIds)) {
            $guardianEmails = StudentParent::whereIn('student_id', $studentIds)
                ->whereNotNull('guardian_email')
                ->where('guardian_email', '!=', '')
                ->pluck('guardian_email')
                ->unique()
                ->all();

            if (!empty($guardianEmails)) {
                $parentUserIds = User::whereIn('email', $guardianEmails)->pluck('id')->all();
                $userIds = array_merge($userIds, $parentUserIds);
            }
        }

        if ($includeTeachers) {
            $teacherQuery = ClassTeacher::where('class_id', $classId);
            if (!empty($sectionId)) {
                $teacherQuery->where(function ($q) use ($sectionId) {
                    $q->where('section_id', $sectionId)->orWhereNull('section_id');
                });
            }
            $teacherIds = $teacherQuery->pluck('teacher_id')->filter()->unique()->all();
            if (!empty($teacherIds)) {
                $staffUserIds = Staff::whereIn('id', $teacherIds)->whereNotNull('user_id')->pluck('user_id')->all();
                $userIds = array_merge($userIds, $staffUserIds);
            }
        }

        return self::sendToUsers($userIds, $title, $body, $data, $type, $senderId);
    }

    /**
     * Send broadcast notification to all active users
     */
    public static function sendBroadcast(string $title, string $body, array $data = [], string $type = 'broadcast', $senderId = null): int
    {
        $allUserIds = User::where('is_active', true)->orWhereNull('is_active')->pluck('id')->all();
        return self::sendToUsers($allUserIds, $title, $body, $data, $type, $senderId);
    }

    /**
     * Dispatch FCM push after HTTP response (non-blocking) or immediately in CLI/cron.
     */
    private static function dispatchFcm(array $tokens, string $title, string $body, array $data, string $type): void
    {
        if (app()->runningInConsole() || app()->runningUnitTests()) {
            self::sendFcmNotification($tokens, $title, $body, $data, $type);
            return;
        }

        app()->terminating(function () use ($tokens, $title, $body, $data, $type) {
            try {
                self::sendFcmNotification($tokens, $title, $body, $data, $type);
            } catch (\Throwable $e) {
                Log::warning('Deferred FCM dispatch error: ' . $e->getMessage());
            }
        });
    }

    /**
     * Dispatch push notifications via Firebase Cloud Messaging (Supports both FCM v1 and Legacy)
     */
    public static function sendFcmNotification(array $tokens, string $title, string $body, array $data = [], string $type = 'general'): array
    {
        $tokens = array_values(array_unique(array_filter($tokens)));
        if (empty($tokens)) {
            return ['success' => false, 'message' => 'No device tokens provided'];
        }

        $credentialsPath = self::getCredentialsPath();

        if ($credentialsPath && file_exists($credentialsPath)) {
            return self::sendViaFcmV1($tokens, $title, $body, $data, $type, $credentialsPath);
        }

        $serverKey = env('FCM_SERVER_KEY');
        if (!empty($serverKey)) {
            return self::sendViaLegacyFcm($tokens, $title, $body, $data, $type, $serverKey);
        }

        Log::info("FCM Notification simulated (No Firebase credentials configured): '{$title}' to " . count($tokens) . " devices.");
        return [
            'success'     => true,
            'simulated'   => true,
            'message'     => 'Firebase credentials not found. In-app database notification saved.',
            'token_count' => count($tokens)
        ];
    }

    /**
     * Send via Firebase Cloud Messaging API (V1) using concurrent Http::pool chunks
     */
    private static function sendViaFcmV1(array $tokens, string $title, string $body, array $data, string $type, string $credentialsPath): array
    {
        $credentials = json_decode(file_get_contents($credentialsPath), true);
        if (empty($credentials) || empty($credentials['project_id'])) {
            return ['success' => false, 'message' => 'Invalid firebase credentials file'];
        }

        $projectId = $credentials['project_id'];
        $accessToken = self::getGoogleAccessToken($credentials);

        if (empty($accessToken)) {
            Log::error('Failed to obtain Google OAuth2 access token for FCM v1');
            return ['success' => false, 'message' => 'Failed to obtain Google OAuth2 access token'];
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $successCount = 0;
        $failCount = 0;
        $badTokens = [];

        $stringData = ['title' => (string) $title, 'body' => (string) $body, 'type' => (string) $type];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v);
        }

        foreach (array_chunk($tokens, 25) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $url, $accessToken, $title, $body, $stringData) {
                $requests = [];
                foreach ($chunk as $idx => $token) {
                    $payload = [
                        'message' => [
                            'token'        => $token,
                            'notification' => [
                                'title' => $title,
                                'body'  => $body,
                            ],
                            'data'    => $stringData,
                            'android' => [
                                'priority'     => 'high',
                                'notification' => [
                                    'sound'        => 'default',
                                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                                ]
                            ],
                            'webpush' => [
                                'headers' => [
                                    'Urgency' => 'high',
                                ],
                                'notification' => [
                                    'title' => $title,
                                    'body'  => $body,
                                ],
                            ],
                            'apns' => [
                                'headers' => [
                                    'apns-priority' => '10',
                                ],
                                'payload' => [
                                    'aps' => [
                                        'sound' => 'default',
                                    ],
                                ],
                            ],
                        ]
                    ];

                    $requests[] = $pool->as((string) $idx)
                        ->withHeaders([
                            'Authorization' => "Bearer {$accessToken}",
                            'Content-Type'  => 'application/json',
                        ])
                        ->timeout(8)
                        ->post($url, $payload);
                }
                return $requests;
            });

            foreach ($chunk as $idx => $token) {
                $response = $responses[(string) $idx] ?? null;
                if (!$response || $response instanceof \Throwable) {
                    $failCount++;
                    if ($response instanceof \Throwable) {
                        Log::warning('FCM v1 pool exception: ' . $response->getMessage());
                    }
                    continue;
                }
                if ($response->successful()) {
                    $successCount++;
                } else {
                    $failCount++;
                    $resJson = $response->json();
                    $errorStatus = $resJson['error']['status'] ?? 'UNKNOWN';
                    Log::warning("FCM v1 send failed [{$errorStatus}]: " . $response->body());
                    if (in_array($errorStatus, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                        $badTokens[] = $token;
                    }
                }
            }
        }

        if (!empty($badTokens)) {
            DeviceToken::whereIn('token', $badTokens)->delete();
            Log::info('Removed ' . count($badTokens) . ' invalid FCM tokens.');
        }

        return [
            'success'       => true,
            'api_version'   => 'v1',
            'success_count' => $successCount,
            'fail_count'    => $failCount,
        ];
    }

    /**
     * Send via Legacy FCM HTTP API
     */
    private static function sendViaLegacyFcm(array $tokens, string $title, string $body, array $data, string $type, string $serverKey): array
    {
        $url = 'https://fcm.googleapis.com/fcm/send';

        $payload = [
            'registration_ids' => $tokens,
            'notification'     => [
                'title' => $title,
                'body'  => $body,
                'sound' => 'default',
            ],
            'data' => array_merge($data, [
                'title'        => $title,
                'body'         => $body,
                'type'         => $type,
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ]),
            'priority' => 'high',
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type'  => 'application/json',
            ])->timeout(10)->post($url, $payload);

            $result = $response->json();

            if (!empty($result['results']) && is_array($result['results'])) {
                $badTokens = [];
                foreach ($result['results'] as $index => $item) {
                    if (isset($item['error']) && in_array($item['error'], ['NotRegistered', 'InvalidRegistration', 'MismatchSenderId'])) {
                        $badToken = $tokens[$index] ?? null;
                        if ($badToken) {
                            $badTokens[] = $badToken;
                        }
                    }
                }
                if (!empty($badTokens)) {
                    DeviceToken::whereIn('token', $badTokens)->delete();
                }
            }

            return ['success' => true, 'api_version' => 'legacy', 'response' => $result];
        } catch (\Throwable $e) {
            Log::error('FCM Legacy Send Exception: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get or generate a Google OAuth2 access token using the Service Account JSON
     */
    private static function getGoogleAccessToken(array $credentials): ?string
    {
        $cacheKey = 'firebase_fcm_v1_access_token_' . md5($credentials['client_email']);

        return Cache::remember($cacheKey, 3300, function () use ($credentials) {
            $now = time();
            $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
            $claims = json_encode([
                'iss'   => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'iat'   => $now,
                'exp'   => $now + 3600
            ]);

            $b64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
            $b64UrlClaims = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($claims));
            $signatureInput = $b64UrlHeader . '.' . $b64UrlClaims;
            $signature = '';

            if (!openssl_sign($signatureInput, $signature, $credentials['private_key'], 'SHA256')) {
                Log::error('Failed to sign JWT with Firebase private key');
                return null;
            }

            $b64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
            $jwt = $signatureInput . '.' . $b64UrlSignature;

            $response = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt
            ]);

            if ($response->failed()) {
                Log::error('FCM OAuth2 token request failed: ' . $response->body());
                return null;
            }

            return $response->json()['access_token'] ?? null;
        });
    }

    /**
     * Determine the path to the Firebase Service Account JSON
     */
    private static function getCredentialsPath(): ?string
    {
        $custom = env('FIREBASE_CREDENTIALS');
        if (!empty($custom)) {
            if (file_exists($custom)) {
                return $custom;
            }
            $baseCustom = base_path($custom);
            if (file_exists($baseCustom)) {
                return $baseCustom;
            }
        }

        $defaultApp = storage_path('app/firebase_credentials.json');
        if (file_exists($defaultApp)) {
            return $defaultApp;
        }

        $defaultFirebase = storage_path('app/firebase/firebase_credentials.json');
        if (file_exists($defaultFirebase)) {
            return $defaultFirebase;
        }

        return null;
    }
}
