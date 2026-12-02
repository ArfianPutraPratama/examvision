<?php

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('exam.{examId}.monitoring', function (User $user, int $examId): bool {
    if (! $user->isTeacher()) {
        return false;
    }

    return Exam::query()
        ->whereKey($examId)
        ->where('teacher_id', $user->id)
        ->exists();
});

Broadcast::channel('attempt.{attemptId}', function (User $user, int $attemptId): bool {
    $attempt = ExamAttempt::query()->with('exam')->find($attemptId);
    if (! $attempt) {
        return false;
    }

    return $user->can('view', $attempt);
});
