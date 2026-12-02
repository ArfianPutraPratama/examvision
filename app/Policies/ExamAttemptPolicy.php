<?php

namespace App\Policies;

use App\Models\ExamAttempt;
use App\Models\User;

class ExamAttemptPolicy
{
    public function view(User $user, ExamAttempt $attempt): bool
    {
        if ($user->isStudent()) {
            return $attempt->user_id === $user->id;
        }

        if ($user->isTeacher()) {
            return $attempt->exam?->teacher_id === $user->id;
        }

        return false;
    }

    public function answer(User $user, ExamAttempt $attempt): bool
    {
        return $user->isStudent()
            && $attempt->user_id === $user->id
            && $attempt->isInProgress();
    }

    public function submit(User $user, ExamAttempt $attempt): bool
    {
        return $user->isStudent() && $attempt->user_id === $user->id;
    }

    public function monitor(User $user, ExamAttempt $attempt): bool
    {
        return $user->isTeacher() && $attempt->exam?->teacher_id === $user->id;
    }
}
