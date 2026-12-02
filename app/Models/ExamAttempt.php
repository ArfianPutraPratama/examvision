<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'exam_id',
    'user_id',
    'status',
    'started_at',
    'expires_at',
    'submitted_at',
    'current_question_number',
    'answered_count',
    'connection_status',
    'camera_status',
    'screen_share_status',
    'last_seen_at',
    'score',
    'is_demo',
])]
class ExamAttempt extends Model
{
    public const STATUS_NOT_STARTED = 'not_started';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_EXPIRED = 'expired';

    public const CONNECTION_ONLINE = 'online';

    public const CONNECTION_RECONNECTING = 'reconnecting';

    public const CONNECTION_OFFLINE = 'offline';

    public const CAMERA_NOT_REQUESTED = 'not_requested';

    public const CAMERA_READY = 'ready';

    public const CAMERA_DENIED = 'denied';

    public const CAMERA_DEMO_PLACEHOLDER = 'demo_placeholder';

    public const CAMERA_ERROR = 'error';

    public const SCREEN_INACTIVE = 'inactive';

    public const SCREEN_ACTIVE = 'active';

    public const SCREEN_STOPPED = 'stopped';

    public const SCREEN_DEMO_PLACEHOLDER = 'demo_placeholder';

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'current_question_number' => 'integer',
            'answered_count' => 'integer',
            'score' => 'decimal:2',
            'is_demo' => 'boolean',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ExamEvent::class)->orderByDesc('occurred_at');
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_EXPIRED], true);
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function remainingSeconds(): int
    {
        if (! $this->expires_at || $this->isFinished()) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    public function hasTimeExpired(): bool
    {
        return $this->isInProgress()
            && $this->expires_at !== null
            && now()->greaterThanOrEqualTo($this->expires_at);
    }

    public function effectiveConnectionStatus(): string
    {
        if ($this->connection_status === self::CONNECTION_OFFLINE) {
            return self::CONNECTION_OFFLINE;
        }

        if ($this->connection_status === self::CONNECTION_RECONNECTING) {
            return self::CONNECTION_RECONNECTING;
        }

        if ($this->isInProgress() && $this->last_seen_at !== null) {
            $threshold = (int) config('examvision.exam.offline_threshold_seconds', 45);
            if ($this->last_seen_at->lt(now()->subSeconds($threshold))) {
                return self::CONNECTION_OFFLINE;
            }
        }

        return $this->connection_status ?: self::CONNECTION_OFFLINE;
    }

    public function formattedRemainingTime(): string
    {
        $seconds = $this->remainingSeconds();
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
        }

        return sprintf('%02d:%02d', $minutes, $secs);
    }
}
