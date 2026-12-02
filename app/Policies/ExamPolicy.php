<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;

class ExamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isTeacher();
    }

    public function create(User $user): bool
    {
        return $user->isTeacher();
    }

    public function view(User $user, Exam $exam): bool
    {
        if ($user->isTeacher()) {
            return $exam->teacher_id === $user->id;
        }

        if (! $exam->isPublished() || ! $exam->isAssignedToStudent($user)) {
            return false;
        }

        if ($exam->isWithinSchedule()) {
            return true;
        }

        return ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function update(User $user, Exam $exam): bool
    {
        return $user->isTeacher() && $exam->teacher_id === $user->id;
    }

    public function publish(User $user, Exam $exam): bool
    {
        return $user->isTeacher() && $exam->teacher_id === $user->id;
    }

    public function monitor(User $user, Exam $exam): bool
    {
        return $user->isTeacher() && $exam->teacher_id === $user->id;
    }

    public function startAttempt(User $user, Exam $exam): bool
    {
        return $user->isStudent()
            && $exam->isPublished()
            && $exam->isWithinSchedule()
            && $exam->isAssignedToStudent($user);
    }
}
