<?php

namespace App\Livewire\Teacher;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\TeacherAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class MonitoringDashboard extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public ?int $examId = null;

    public string $filter = 'all';

    public string $search = '';

    public string $gridMode = 'compact';

    public ?int $selectedStudentId = null;

    public string $aiModelKey = 'vggface-fer2013';

    public function mount(?int $examId = null): void
    {
        $this->examId = $examId;
        $this->aiModelKey = $this->resolveSelectedExam()?->ai_model_key
            ?? (string) config('examvision.ai_service.default_model_key');
    }

    public function selectExam(int $examId): void
    {
        $exam = Exam::query()
            ->where('teacher_id', auth()->id())
            ->findOrFail($examId);
        $this->authorize('monitor', $exam);

        $this->examId = $exam->id;
        $this->selectedStudentId = null;
        $this->aiModelKey = $exam->ai_model_key
            ?? (string) config('examvision.ai_service.default_model_key');
    }

    public function updateAiModel(): void
    {
        $exam = $this->resolveSelectedExam();
        if (! $exam) {
            return;
        }

        $this->authorize('update', $exam);

        $model = config("examvision.ai_service.models.{$this->aiModelKey}");
        if (! $model || ! $model['available']) {
            $this->addError('aiModelKey', 'Model ini belum tersedia untuk digunakan.');

            return;
        }

        $exam->update(['ai_model_key' => $this->aiModelKey]);
        $this->resetErrorBag('aiModelKey');
    }

    public function setFilter(string $filter): void
    {
        $allowed = ['all', 'online', 'offline', 'camera_issue', 'screen_active'];
        $this->filter = in_array($filter, $allowed, true) ? $filter : 'all';
    }

    public function setGridMode(string $mode): void
    {
        $this->gridMode = in_array($mode, ['compact', 'comfortable'], true) ? $mode : 'compact';
    }

    public function selectParticipant(int $studentId, TeacherAuditService $auditService): void
    {
        $exam = $this->resolveSelectedExam();
        if (! $exam) {
            return;
        }

        $this->authorize('monitor', $exam);

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $studentId)
            ->first();

        $this->selectedStudentId = $studentId;

        $auditService->log(
            auth()->user(),
            'focus_participant',
            examId: $exam->id,
            attemptId: $attempt?->id
        );
    }

    public function closeDetail(): void
    {
        $this->selectedStudentId = null;
    }

    #[On('exam-monitoring-updated')]
    public function refreshMonitoring(?int $examId = null): void
    {
        if ($examId !== null && $examId !== $this->examId) {
            return;
        }
    }

    public function render(): View
    {
        $teacher = auth()->user();
        $exams = Exam::query()
            ->where('teacher_id', $teacher->id)
            ->orderByRaw("CASE status WHEN 'published' THEN 0 WHEN 'draft' THEN 1 ELSE 2 END")
            ->orderByDesc('updated_at')
            ->get();

        $exam = $this->resolveSelectedExam($exams);

        if (! $exam) {
            return view('livewire.teacher.monitoring-dashboard', [
                'exams' => $exams,
                'exam' => null,
                'participants' => collect(),
                'summary' => [
                    'total' => 0,
                    'online' => 0,
                    'in_progress' => 0,
                    'offline' => 0,
                    'camera_issue' => 0,
                    'screen_active' => 0,
                ],
                'focusedParticipant' => null,
                'focusedQuestion' => null,
                'focusedAnsweredNumbers' => [],
                'focusedEvents' => collect(),
                'totalQuestions' => 0,
            ]);
        }

        $this->authorize('monitor', $exam);

        $totalQuestions = $exam->questions()->count();
        $students = $exam->assignedStudentsQuery()
            ->with('classes')
            ->get();

        $attemptsByUser = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->get()
            ->keyBy('user_id');

        $allParticipants = $students->map(function (User $student) use ($attemptsByUser, $totalQuestions, $exam): array {
            /** @var ExamAttempt|null $attempt */
            $attempt = $attemptsByUser->get($student->id);
            $connectionStatus = $attempt ? $attempt->effectiveConnectionStatus() : ExamAttempt::CONNECTION_OFFLINE;
            $mediaIsAvailable = $attempt
                && $attempt->isInProgress()
                && ! $attempt->hasTimeExpired()
                && $connectionStatus === ExamAttempt::CONNECTION_ONLINE;
            $storedCameraStatus = $attempt?->camera_status ?? ExamAttempt::CAMERA_NOT_REQUESTED;
            $cameraStatus = $mediaIsAvailable
                ? $storedCameraStatus
                : (in_array($storedCameraStatus, [ExamAttempt::CAMERA_DENIED, ExamAttempt::CAMERA_ERROR], true)
                    ? $storedCameraStatus
                    : ExamAttempt::CAMERA_NOT_REQUESTED);
            $screenStatus = $mediaIsAvailable
                ? ($attempt?->screen_share_status ?? ExamAttempt::SCREEN_INACTIVE)
                : ($attempt ? ExamAttempt::SCREEN_STOPPED : ExamAttempt::SCREEN_INACTIVE);
            $answeredCount = $attempt?->answered_count ?? 0;
            $progressPercent = $totalQuestions > 0 ? (int) round(($answeredCount / $totalQuestions) * 100) : 0;
            $predictionIsCurrent = $attempt
                && $attempt->isInProgress()
                && ! $attempt->hasTimeExpired()
                && $connectionStatus === ExamAttempt::CONNECTION_ONLINE
                && $cameraStatus === ExamAttempt::CAMERA_READY
                && $attempt->ai_captured_at !== null
                && $attempt->ai_captured_at->gte(now()->subSeconds(max(
                    1,
                    (int) config('examvision.exam.offline_threshold_seconds', 45)
                )));

            return [
                'student' => $student,
                'seat_number' => $student->classes->first()?->pivot?->seat_number,
                'attempt' => $attempt,
                'attempt_status' => $attempt?->status ?? ExamAttempt::STATUS_NOT_STARTED,
                'connection_status' => $connectionStatus,
                'camera_status' => $cameraStatus,
                'screen_share_status' => $screenStatus,
                'current_question_number' => $attempt?->current_question_number ?? 0,
                'answered_count' => $answeredCount,
                'progress_percent' => $progressPercent,
                'remaining_time' => $attempt ? $attempt->formattedRemainingTime() : sprintf('%02d:00', $exam->duration_minutes),
                'has_camera_issue' => in_array($cameraStatus, [ExamAttempt::CAMERA_DENIED, ExamAttempt::CAMERA_ERROR], true),
                'is_screen_active' => $screenStatus === ExamAttempt::SCREEN_ACTIVE,
                'is_disconnected' => $attempt && $attempt->isInProgress() && in_array($connectionStatus, [ExamAttempt::CONNECTION_OFFLINE, ExamAttempt::CONNECTION_RECONNECTING], true),
                'is_online' => $attempt && $connectionStatus === ExamAttempt::CONNECTION_ONLINE,
                'face_detected' => $predictionIsCurrent && (bool) $attempt->face_detected,
                'face_count' => $predictionIsCurrent ? $attempt->face_count : null,
                'bounding_box' => $predictionIsCurrent ? $attempt->bounding_box : null,
                'face_confidence' => $predictionIsCurrent ? $attempt->face_confidence : null,
                'emotion' => $predictionIsCurrent ? $attempt->emotion_label : null,
                'emotion_confidence' => $predictionIsCurrent ? $attempt->emotion_confidence : null,
                'ai_model_key' => $attempt?->ai_model_key,
                'ai_captured_at' => $predictionIsCurrent ? $attempt->ai_captured_at : null,
            ];
        });

        $summary = [
            'total' => $allParticipants->count(),
            'online' => $allParticipants->where('is_online', true)->count(),
            'in_progress' => $allParticipants->where('attempt_status', ExamAttempt::STATUS_IN_PROGRESS)->count(),
            'offline' => $allParticipants->where('is_disconnected', true)->count(),
            'offline_or_not_started' => $allParticipants->filter(fn (array $row): bool => $row['is_disconnected']
                || $row['attempt_status'] === ExamAttempt::STATUS_NOT_STARTED)->count(),
            'camera_issue' => $allParticipants->where('has_camera_issue', true)->count(),
            'screen_active' => $allParticipants->where('is_screen_active', true)->count(),
        ];

        $searchTerm = mb_strtolower(trim($this->search));
        $filtered = $allParticipants->filter(function (array $row) use ($searchTerm): bool {
            if ($searchTerm !== '') {
                $nameMatch = str_contains(mb_strtolower($row['student']->name), $searchTerm);
                $nisMatch = str_contains(mb_strtolower((string) $row['student']->identity_number), $searchTerm);
                if (! $nameMatch && ! $nisMatch) {
                    return false;
                }
            }

            return match ($this->filter) {
                'online' => $row['is_online'],
                'offline' => $row['is_disconnected'] || $row['attempt_status'] === ExamAttempt::STATUS_NOT_STARTED,
                'camera_issue' => $row['has_camera_issue'],
                'screen_active' => $row['is_screen_active'],
                default => true,
            };
        })->values();

        $focusedParticipant = $this->selectedStudentId
            ? $allParticipants->first(fn (array $row) => $row['student']->id === $this->selectedStudentId)
            : null;

        $focusedQuestion = null;
        $focusedAnsweredNumbers = [];
        $focusedEvents = collect();

        if ($focusedParticipant && $focusedParticipant['attempt']) {
            /** @var ExamAttempt $focusedAttempt */
            $focusedAttempt = $focusedParticipant['attempt'];
            $questionNumber = max(1, (int) $focusedAttempt->current_question_number);

            $focusedQuestion = $exam->questions()
                ->with('options')
                ->where('sort_order', $questionNumber)
                ->first();

            $focusedAnsweredNumbers = $focusedAttempt->answers()
                ->whereNotNull('question_option_id')
                ->pluck('question_number')
                ->map(fn ($num) => (int) $num)
                ->all();

            $focusedEvents = $focusedAttempt->events()->limit(8)->get();
        }

        return view('livewire.teacher.monitoring-dashboard', [
            'exams' => $exams,
            'exam' => $exam,
            'participants' => $filtered,
            'summary' => $summary,
            'focusedParticipant' => $focusedParticipant,
            'focusedQuestion' => $focusedQuestion,
            'focusedAnsweredNumbers' => $focusedAnsweredNumbers,
            'focusedEvents' => $focusedEvents,
            'totalQuestions' => $totalQuestions,
        ]);
    }

    /**
     * @param  Collection<int, Exam>|null  $exams
     */
    private function resolveSelectedExam(?Collection $exams = null): ?Exam
    {
        $teacher = auth()->user();
        $list = $exams ?? Exam::query()->where('teacher_id', $teacher->id)->get();

        if ($this->examId) {
            return $list->firstWhere('id', $this->examId);
        }

        $first = $list->firstWhere('status', Exam::STATUS_PUBLISHED) ?? $list->first();
        $this->examId = $first?->id;

        return $first;
    }
}
