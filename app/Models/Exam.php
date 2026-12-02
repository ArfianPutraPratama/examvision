<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'teacher_id',
    'title',
    'code',
    'subject',
    'instructions',
    'duration_minutes',
    'starts_at',
    'ends_at',
    'status',
    'allow_teacher_answer_key',
    'show_score_after_submit',
    'ai_model_key',
    'is_demo',
])]
class Exam extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_minutes' => 'integer',
            'allow_teacher_answer_key' => 'boolean',
            'show_score_after_submit' => 'boolean',
            'ai_model_key' => 'string',
            'is_demo' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('sort_order');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ExamAssignment::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isScheduledUpcoming(): bool
    {
        return $this->starts_at !== null && now()->lt($this->starts_at);
    }

    public function isScheduleEnded(): bool
    {
        return $this->ends_at !== null && now()->greaterThanOrEqualTo($this->ends_at);
    }

    public function isWithinSchedule(): bool
    {
        return ! $this->isScheduledUpcoming() && ! $this->isScheduleEnded();
    }

    public function scheduleStatusLabel(): string
    {
        if (! $this->isPublished()) {
            return 'Draft';
        }

        if ($this->isScheduledUpcoming()) {
            return 'Terjadwal';
        }

        if ($this->isScheduleEnded()) {
            return 'Jadwal Berakhir';
        }

        return 'Aktif';
    }

    public function isAssignedToStudent(User $student): bool
    {
        if (! $student->isStudent()) {
            return false;
        }

        $classIds = $student->classes()->pluck('classes.id');

        return $this->assignments()
            ->where(function (Builder $query) use ($student, $classIds): void {
                $query->where('user_id', $student->id)
                    ->when($classIds->isNotEmpty(), function (Builder $sub) use ($classIds): void {
                        $sub->orWhereIn('class_id', $classIds);
                    });
            })
            ->exists();
    }

    public function assignedStudentsQuery(): Builder
    {
        $directUserIds = $this->assignments()->whereNotNull('user_id')->pluck('user_id');
        $classIds = $this->assignments()->whereNotNull('class_id')->pluck('class_id');

        return User::query()
            ->where('role', User::ROLE_STUDENT)
            ->where(function (Builder $query) use ($directUserIds, $classIds): void {
                if ($directUserIds->isNotEmpty()) {
                    $query->whereIn('id', $directUserIds);
                }

                if ($classIds->isNotEmpty()) {
                    $method = $directUserIds->isNotEmpty() ? 'orWhereHas' : 'whereHas';
                    $query->{$method}('classes', function (Builder $sub) use ($classIds): void {
                        $sub->whereIn('classes.id', $classIds);
                    });
                }

                if ($directUserIds->isEmpty() && $classIds->isEmpty()) {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderBy('identity_number')
            ->orderBy('name');
    }
}
