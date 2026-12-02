<?php

namespace App\Services;

use App\Models\TeacherAccessLog;
use App\Models\User;
use Illuminate\Http\Request;

class TeacherAuditService
{
    public function log(
        User $teacher,
        string $action,
        ?int $examId = null,
        ?int $attemptId = null,
        ?Request $request = null
    ): TeacherAccessLog {
        $req = $request ?? request();

        return TeacherAccessLog::query()->create([
            'teacher_id' => $teacher->id,
            'exam_id' => $examId,
            'exam_attempt_id' => $attemptId,
            'action' => $action,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'accessed_at' => now(),
        ]);
    }
}
