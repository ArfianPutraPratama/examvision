<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'identity_number', 'role', 'created_by_teacher_id', 'password', 'student_pin_encrypted', 'is_demo'])]
#[Hidden(['password', 'remember_token', 'student_pin_encrypted'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_TEACHER = 'teacher';

    public const ROLE_STUDENT = 'student';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'student_pin_encrypted' => 'encrypted',
            'is_demo' => 'boolean',
        ];
    }

    public function isTeacher(): bool
    {
        return $this->role === self::ROLE_TEACHER;
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'class_members', 'user_id', 'class_id')
            ->withPivot('seat_number')
            ->withTimestamps();
    }

    public function taughtClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'teacher_id');
    }

    public function createdExams(): HasMany
    {
        return $this->hasMany(Exam::class, 'teacher_id');
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'user_id');
    }

    public function getReadableStudentPin(): ?string
    {
        if (! $this->isStudent()) {
            return null;
        }

        try {
            return $this->student_pin_encrypted ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function canTeacherManagePin(self $teacher): bool
    {
        if (! $this->isStudent() || ! $teacher->isTeacher()) {
            return false;
        }

        return $this->is_demo
            || (int) $this->created_by_teacher_id === (int) $teacher->id
            || $this->classes()->where('teacher_id', $teacher->id)->exists()
            || ExamAssignment::query()
                ->where('user_id', $this->id)
                ->whereHas('exam', fn (Builder $query) => $query->where('teacher_id', $teacher->id))
                ->exists()
            || ($this->created_by_teacher_id === null
                && ! $this->classes()->exists()
                && ! ExamAssignment::query()->where('user_id', $this->id)->exists());
    }

    public function assignedExamsQuery(): Builder
    {
        $classIds = $this->classes()->pluck('classes.id');

        return Exam::query()
            ->where('status', Exam::STATUS_PUBLISHED)
            ->whereHas('assignments', function (Builder $query) use ($classIds): void {
                $query->where('user_id', $this->id)
                    ->when($classIds->isNotEmpty(), function (Builder $sub) use ($classIds): void {
                        $sub->orWhereIn('class_id', $classIds);
                    });
            });
    }
}
