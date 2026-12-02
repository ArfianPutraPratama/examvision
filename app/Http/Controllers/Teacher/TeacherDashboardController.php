<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\TeacherAccessLog;
use App\Services\TeacherAuditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherDashboardController extends Controller
{
    public function dashboard(Request $request, TeacherAuditService $auditService): View
    {
        $teacher = $request->user();
        $auditService->log($teacher, 'view_dashboard', request: $request);

        $exams = Exam::query()
            ->where('teacher_id', $teacher->id)
            ->withCount('questions')
            ->orderByRaw("CASE status WHEN 'published' THEN 0 WHEN 'draft' THEN 1 ELSE 2 END")
            ->orderByDesc('updated_at')
            ->get();

        $activeExams = $exams->where('status', Exam::STATUS_PUBLISHED);
        $examIds = $exams->pluck('id');

        $attempts = ExamAttempt::query()
            ->whereIn('exam_id', $examIds)
            ->get();

        $registeredStudentsCount = $exams->sum(fn (Exam $exam) => $exam->assignedStudentsQuery()->count());

        $onlineCount = $attempts->filter(fn (ExamAttempt $a) => $a->isInProgress() && $a->effectiveConnectionStatus() === ExamAttempt::CONNECTION_ONLINE)->count();
        $inProgressCount = $attempts->where('status', ExamAttempt::STATUS_IN_PROGRESS)->count();
        $disconnectedCount = $attempts->filter(fn (ExamAttempt $a) => $a->isInProgress() && in_array($a->effectiveConnectionStatus(), [ExamAttempt::CONNECTION_OFFLINE, ExamAttempt::CONNECTION_RECONNECTING], true))->count();

        return view('teacher.dashboard', [
            'exams' => $exams,
            'metrics' => [
                'active_exams' => $activeExams->count(),
                'registered_students' => $registeredStudentsCount,
                'online' => $onlineCount,
                'in_progress' => $inProgressCount,
                'disconnected' => $disconnectedCount,
            ],
        ]);
    }

    public function history(Request $request): View
    {
        $teacher = $request->user();
        $examIds = Exam::query()->where('teacher_id', $teacher->id)->pluck('id');

        $completedAttempts = ExamAttempt::query()
            ->whereIn('exam_id', $examIds)
            ->whereIn('status', [ExamAttempt::STATUS_SUBMITTED, ExamAttempt::STATUS_EXPIRED])
            ->with(['user', 'exam'])
            ->orderByDesc('submitted_at')
            ->limit(50)
            ->get();

        $auditLogs = TeacherAccessLog::query()
            ->where('teacher_id', $teacher->id)
            ->with(['exam', 'attempt.user'])
            ->orderByDesc('accessed_at')
            ->limit(30)
            ->get();

        return view('teacher.history', [
            'completedAttempts' => $completedAttempts,
            'auditLogs' => $auditLogs,
        ]);
    }
}
