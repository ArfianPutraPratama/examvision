<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\User;
use Firebase\JWT\JWT;
use RuntimeException;

class LivekitTokenService
{
    public function roomNameForExam(Exam $exam): string
    {
        $prefix = (string) config('examvision.livekit.room_prefix', 'examvision-room-');

        return $prefix.$exam->id;
    }

    public function identityForUser(User $user): string
    {
        $rolePrefix = $user->isTeacher() ? 'teacher' : 'student';

        return "{$rolePrefix}-{$user->id}";
    }

    /**
     * Generate a scoped LiveKit HS256 JWT access token for an exam room.
     *
     * @return array{token: string, url: string, room: string, identity: string, ttl: int}
     */
    public function createExamRoomToken(Exam $exam, User $user): array
    {
        $apiKey = trim((string) config('examvision.livekit.api_key'));
        $apiSecret = trim((string) config('examvision.livekit.api_secret'));
        $url = trim((string) config('examvision.livekit.url'));

        if ($apiKey === '' || $apiSecret === '' || $url === '') {
            throw new RuntimeException('Konfigurasi LIVEKIT_URL, LIVEKIT_API_KEY, atau LIVEKIT_API_SECRET belum lengkap.');
        }

        $now = time();
        $ttl = max(60, (int) config('examvision.livekit.token_ttl_seconds', 3600));
        $roomName = $this->roomNameForExam($exam);
        $identity = $this->identityForUser($user);
        $isStudent = $user->isStudent();
        $isTeacher = $user->isTeacher();

        $payload = [
            'iss' => $apiKey,
            'sub' => $identity,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => $identity.'-'.$now,
            'name' => $user->name,
            'metadata' => json_encode([
                'user_id' => $user->id,
                'role' => $user->role,
                'identity_number' => $user->identity_number,
                'exam_id' => $exam->id,
            ], JSON_THROW_ON_ERROR),
            'video' => [
                'roomJoin' => true,
                'room' => $roomName,
                'canPublish' => $isStudent,
                'canPublishData' => false,
                'canSubscribe' => $isTeacher,
                'canPublishSources' => $isStudent ? ['camera', 'screen_share'] : [],
            ],
        ];

        $token = JWT::encode($payload, $apiSecret, 'HS256');

        return [
            'token' => $token,
            'url' => $url,
            'room' => $roomName,
            'identity' => $identity,
            'ttl' => $ttl,
        ];
    }
}
