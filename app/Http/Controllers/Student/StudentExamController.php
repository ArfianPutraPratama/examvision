<?php

namespace App\Http\Controllers\Student;

use App\Events\ExamAttemptMonitoringUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SaveAnswerRequest;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Services\ExamAttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class StudentExamController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user();
        $activeExamCode = $request->session()->get('active_exam_code');

        $assignedExams = $student->assignedExamsQuery()
            ->when($activeExamCode, fn ($query) => $query->where('code', $activeExamCode))
            ->with(['teacher', 'questions'])
            ->withCount('questions')
            ->orderBy('starts_at')
            ->orderByDesc('is_demo')
            ->orderBy('title')
            ->get();

        $attemptsByExam = ExamAttempt::query()
            ->where('user_id', $student->id)
            ->whereIn('exam_id', $assignedExams->pluck('id'))
            ->get()
            ->keyBy('exam_id');

        $activeExams = $assignedExams->filter(function (Exam $exam) use ($attemptsByExam): bool {
            $attempt = $attemptsByExam->get($exam->id);
            if ($attempt && $attempt->isFinished()) {
                return false;
            }

            return $exam->isWithinSchedule();
        })->values();

        $completedExams = $assignedExams->filter(function (Exam $exam) use ($attemptsByExam): bool {
            $attempt = $attemptsByExam->get($exam->id);

            return $attempt !== null && $attempt->isFinished();
        })->values();

        $upcomingCount = $assignedExams->filter(fn (Exam $exam) => $exam->isScheduledUpcoming())->count();

        return view('student.exams.index', [
            'exams' => $activeExams,
            'completedExams' => $completedExams,
            'upcomingCount' => $upcomingCount,
            'attemptsByExam' => $attemptsByExam,
            'highlightedExamCode' => $activeExamCode,
        ]);
    }

    public function lobby(Request $request, Exam $exam): View
    {
        $this->authorize('view', $exam);

        $student = $request->user();
        $exam->loadCount('questions')->load('teacher');

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->first();

        return view('student.exams.lobby', [
            'exam' => $exam,
            'attempt' => $attempt,
            'studentClasses' => $student->classes()->get(),
        ]);
    }

    public function start(Request $request, Exam $exam, ExamAttemptService $attemptService): RedirectResponse
    {
        $this->authorize('startAttempt', $exam);

        $attempt = $attemptService->startOrResume($exam, $request->user());
        event(new ExamAttemptMonitoringUpdated($attempt));

        return redirect()->route('student.attempts.show', $attempt);
    }

    public function showAttempt(ExamAttempt $attempt): View
    {
        $this->authorize('view', $attempt);

        $attempt->load(['exam.teacher', 'user']);

        return view('student.attempts.show', [
            'attempt' => $attempt,
        ]);
    }

    public function saveAnswer(
        SaveAnswerRequest $request,
        ExamAttempt $attempt,
        ExamQuestion $question,
        ExamAttemptService $attemptService
    ): JsonResponse {
        $this->authorize('answer', $attempt);

        try {
            $answer = $attemptService->saveAnswer(
                $attempt,
                $question,
                (int) $request->integer('option_id')
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        event(new ExamAttemptMonitoringUpdated($attempt->fresh()));

        return response()->json([
            'status' => 'saved',
            'question_number' => $answer->question_number,
            'option_id' => $answer->question_option_id,
            'answered_count' => $attempt->fresh()->answered_count,
            'saved_at' => $answer->answered_at?->format('H:i:s'),
        ]);
    }

    public function heartbeat(
        Request $request,
        ExamAttempt $attempt,
        ExamAttemptService $attemptService
    ): JsonResponse {
        $this->authorize('answer', $attempt);

        $validated = $request->validate([
            'current_question_number' => ['nullable', 'integer', 'min:1'],
            'connection_status' => ['nullable', 'string', 'in:online,reconnecting,offline'],
            'camera_status' => ['nullable', 'string'],
            'screen_share_status' => ['nullable', 'string'],
        ]);

        $previousCamera = $attempt->camera_status;
        $previousScreen = $attempt->screen_share_status;

        $updated = $attemptService->updateProgress(
            $attempt,
            $validated['current_question_number'] ?? null,
            $validated['connection_status'] ?? 'online',
            $validated['camera_status'] ?? null,
            $validated['screen_share_status'] ?? null,
        );

        if (! empty($validated['camera_status']) && $validated['camera_status'] !== $previousCamera) {
            $attemptService->recordEvent($updated, $request->user(), 'camera_permission', [
                'status' => $updated->camera_status,
            ]);
        }

        if (! empty($validated['screen_share_status']) && $validated['screen_share_status'] !== $previousScreen) {
            $eventName = $updated->screen_share_status === ExamAttempt::SCREEN_ACTIVE
                ? 'screen_share_start'
                : 'screen_share_stop';
            $attemptService->recordEvent($updated, $request->user(), $eventName, [
                'status' => $updated->screen_share_status,
            ]);
        }

        event(new ExamAttemptMonitoringUpdated($updated));

        return response()->json([
            'status' => $updated->status,
            'remaining_seconds' => $updated->remainingSeconds(),
            'connection_status' => $updated->connection_status,
            'camera_status' => $updated->camera_status,
            'screen_share_status' => $updated->screen_share_status,
        ]);
    }

    public function submit(
        ExamAttempt $attempt,
        ExamAttemptService $attemptService
    ): RedirectResponse {
        $this->authorize('submit', $attempt);

        $updated = $attemptService->finalize($attempt, ExamAttempt::STATUS_SUBMITTED);
        event(new ExamAttemptMonitoringUpdated($updated));

        return redirect()
            ->route('student.attempts.show', $attempt)
            ->with('status', 'Jawaban ujian Anda telah berhasil dikumpulkan.');
    }
}
