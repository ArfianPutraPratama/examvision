<?php

namespace App\Livewire\Student;

use App\Events\ExamAttemptMonitoringUpdated;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Services\ExamAttemptService;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ExamRunner extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $attemptId;

    public int $currentQuestionNumber = 1;

    /** @var array<int, int> */
    public array $selectedAnswers = [];

    public ?string $lastSavedAt = null;

    public string $connectionState = ExamAttempt::CONNECTION_ONLINE;

    public string $cameraPlaceholderStatus = ExamAttempt::CAMERA_DEMO_PLACEHOLDER;

    public string $screenSharePlaceholderState = ExamAttempt::SCREEN_DEMO_PLACEHOLDER;

    public bool $showSubmitModal = false;

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public function mount(ExamAttempt $attempt, ExamAttemptService $attemptService): void
    {
        $this->authorize('view', $attempt);

        if ($attempt->hasTimeExpired()) {
            $attempt = $attemptService->finalize($attempt, ExamAttempt::STATUS_EXPIRED);
        }

        $this->attemptId = $attempt->id;
        $this->connectionState = $attempt->connection_status ?: ExamAttempt::CONNECTION_ONLINE;
        $this->cameraPlaceholderStatus = $attempt->camera_status ?: ExamAttempt::CAMERA_DEMO_PLACEHOLDER;
        $this->screenSharePlaceholderState = $attempt->screen_share_status ?: ExamAttempt::SCREEN_DEMO_PLACEHOLDER;

        $totalQuestions = $attempt->exam->questions()->count();
        $savedQuestion = $attempt->current_question_number ?: 1;
        $this->currentQuestionNumber = $totalQuestions > 0
            ? max(1, min($savedQuestion, $totalQuestions))
            : 1;

        $this->selectedAnswers = $attempt->answers()
            ->whereNotNull('question_option_id')
            ->pluck('question_option_id', 'exam_question_id')
            ->map(fn ($value) => (int) $value)
            ->all();

        $lastAnswer = $attempt->answers()->orderByDesc('answered_at')->first();
        $this->lastSavedAt = $lastAnswer?->answered_at?->format('H:i:s');
    }

    public function goToQuestion(int $number, ExamAttemptService $attemptService): void
    {
        $attempt = $this->loadAttempt();
        $questions = $this->questionsForAttempt($attempt);
        $total = $questions->count();

        if ($total === 0) {
            return;
        }

        $target = max(1, min($number, $total));
        $this->currentQuestionNumber = $target;

        if ($attempt->isInProgress()) {
            $updated = $attemptService->updateProgress($attempt, questionNumber: $target, connectionStatus: $this->connectionState);
            event(new ExamAttemptMonitoringUpdated($updated));
        }
    }

    public function previousQuestion(ExamAttemptService $attemptService): void
    {
        $this->goToQuestion($this->currentQuestionNumber - 1, $attemptService);
    }

    public function nextQuestion(ExamAttemptService $attemptService): void
    {
        $this->goToQuestion($this->currentQuestionNumber + 1, $attemptService);
    }

    public function selectOption(int $questionId, int $optionId, ExamAttemptService $attemptService): void
    {
        $attempt = $this->loadAttempt();
        $this->authorize('answer', $attempt);

        $question = ExamQuestion::query()
            ->where('id', $questionId)
            ->where('exam_id', $attempt->exam_id)
            ->firstOrFail();

        try {
            $answer = $attemptService->saveAnswer($attempt, $question, $optionId);
            event(new ExamAttemptMonitoringUpdated($attempt->fresh()));
            $this->selectedAnswers[$questionId] = $optionId;
            $this->lastSavedAt = $answer->answered_at?->format('H:i:s') ?? now()->format('H:i:s');
            $this->errorMessage = null;
            $this->feedbackMessage = "Jawaban soal #{$question->sort_order} tersimpan otomatis.";
        } catch (InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function toggleDemoCameraReadiness(ExamAttemptService $attemptService): void
    {
        $attempt = $this->loadAttempt();
        $this->authorize('answer', $attempt);

        $nextStatus = $this->cameraPlaceholderStatus === ExamAttempt::CAMERA_READY
            ? ExamAttempt::CAMERA_DEMO_PLACEHOLDER
            : ExamAttempt::CAMERA_READY;

        $this->cameraPlaceholderStatus = $nextStatus;
        $attemptService->updateProgress($attempt, cameraStatus: $nextStatus);
        $attemptService->recordEvent($attempt, $attempt->user, 'camera_permission_demo', [
            'status' => $nextStatus,
            'note' => 'DEMO Tahap 1 placeholder — LiveKit belum aktif',
        ]);

        $this->feedbackMessage = $nextStatus === ExamAttempt::CAMERA_READY
            ? 'Status kesiapan kamera DEMO ditandai siap (tidak ada stream video dikirim pada Tahap 1).'
            : 'Kamera kembali ke status placeholder DEMO.';
    }

    public function toggleDemoScreenShare(ExamAttemptService $attemptService): void
    {
        $attempt = $this->loadAttempt();
        $this->authorize('answer', $attempt);

        $isActive = $this->screenSharePlaceholderState === ExamAttempt::SCREEN_ACTIVE;
        $nextStatus = $isActive ? ExamAttempt::SCREEN_STOPPED : ExamAttempt::SCREEN_ACTIVE;

        $this->screenSharePlaceholderState = $nextStatus;
        $attemptService->updateProgress($attempt, screenShareStatus: $nextStatus);
        $attemptService->recordEvent(
            $attempt,
            $attempt->user,
            $isActive ? 'screen_share_stop_demo' : 'screen_share_start_demo',
            ['note' => 'DEMO Tahap 1 placeholder — LiveKit WebRTC aktif di Tahap 3']
        );

        $this->feedbackMessage = $isActive
            ? 'Simulasi berbagi layar DEMO dihentikan.'
            : 'Simulasi berbagi layar DEMO ditandai aktif (LiveKit WebRTC akan terhubung pada Tahap 3).';
    }

    #[On('exam-camera-status-changed')]
    public function updateCameraStatus(ExamAttemptService $attemptService, string $status, ?string $message = null): void
    {
        $allowed = [
            ExamAttempt::CAMERA_NOT_REQUESTED,
            ExamAttempt::CAMERA_READY,
            ExamAttempt::CAMERA_DENIED,
            ExamAttempt::CAMERA_DEMO_PLACEHOLDER,
            ExamAttempt::CAMERA_ERROR,
        ];

        if (! in_array($status, $allowed, true)) {
            return;
        }

        $attempt = $this->loadAttempt();
        if (! $attempt->isInProgress()) {
            return;
        }

        $this->cameraPlaceholderStatus = $status;
        $updated = $attemptService->updateProgress($attempt, cameraStatus: $status);
        event(new ExamAttemptMonitoringUpdated($updated));
        $attemptService->recordEvent($attempt, $attempt->user, 'camera_permission', [
            'status' => $status,
        ]);

        if ($message) {
            $this->feedbackMessage = $message;
        }
    }

    #[On('exam-screen-status-changed')]
    public function updateScreenShareStatus(ExamAttemptService $attemptService, string $status, ?string $message = null): void
    {
        $allowed = [
            ExamAttempt::SCREEN_INACTIVE,
            ExamAttempt::SCREEN_ACTIVE,
            ExamAttempt::SCREEN_STOPPED,
            ExamAttempt::SCREEN_DEMO_PLACEHOLDER,
        ];

        if (! in_array($status, $allowed, true)) {
            return;
        }

        $attempt = $this->loadAttempt();
        if (! $attempt->isInProgress()) {
            return;
        }

        $this->screenSharePlaceholderState = $status;
        $updated = $attemptService->updateProgress($attempt, screenShareStatus: $status);
        event(new ExamAttemptMonitoringUpdated($updated));
        $attemptService->recordEvent(
            $attempt,
            $attempt->user,
            $status === ExamAttempt::SCREEN_ACTIVE ? 'screen_share_start' : 'screen_share_stop',
            ['status' => $status]
        );

        if ($message) {
            $this->feedbackMessage = $message;
        }
    }

    #[On('exam-connection-changed')]
    public function updateConnectionState(string $state, ExamAttemptService $attemptService): void
    {
        $allowed = [
            ExamAttempt::CONNECTION_ONLINE,
            ExamAttempt::CONNECTION_RECONNECTING,
            ExamAttempt::CONNECTION_OFFLINE,
        ];

        if (! in_array($state, $allowed, true)) {
            return;
        }

        $this->connectionState = $state;
        $attempt = $this->loadAttempt();

        if ($attempt->isInProgress()) {
            $updated = $attemptService->updateProgress($attempt, connectionStatus: $state);
            event(new ExamAttemptMonitoringUpdated($updated));
            $attemptService->recordEvent($attempt, $attempt->user, 'connection_state', ['status' => $state]);
        }
    }

    public function heartbeat(ExamAttemptService $attemptService): void
    {
        $attempt = $this->loadAttempt();

        if (! $attempt->isInProgress()) {
            return;
        }

        $updated = $attemptService->updateProgress(
            $attempt,
            questionNumber: $this->currentQuestionNumber,
            connectionStatus: $this->connectionState
        );
        event(new ExamAttemptMonitoringUpdated($updated));

        if ($updated->isFinished()) {
            $this->feedbackMessage = 'Waktu ujian telah berakhir dan jawaban telah dikumpulkan otomatis.';
        }
    }

    #[On('exam-timer-expired')]
    public function handleTimerExpired(ExamAttemptService $attemptService): void
    {
        $attempt = $this->loadAttempt();
        if ($attempt->isInProgress()) {
            $updated = $attemptService->finalize($attempt, ExamAttempt::STATUS_EXPIRED);
            event(new ExamAttemptMonitoringUpdated($updated));
            $this->showSubmitModal = false;
            $this->feedbackMessage = 'Waktu ujian berakhir. Seluruh jawaban tersimpan telah dikumpulkan.';
        }
    }

    public function openSubmitModal(): void
    {
        $this->showSubmitModal = true;
    }

    public function closeSubmitModal(): void
    {
        $this->showSubmitModal = false;
    }

    public function submitExam(ExamAttemptService $attemptService): void
    {
        $attempt = $this->loadAttempt();
        $this->authorize('submit', $attempt);

        $updated = $attemptService->finalize($attempt, ExamAttempt::STATUS_SUBMITTED);
        event(new ExamAttemptMonitoringUpdated($updated));
        $this->showSubmitModal = false;
        $this->feedbackMessage = 'Ujian berhasil dikumpulkan. Terima kasih telah mengikuti ujian.';
    }

    public function render(): View
    {
        $attempt = $this->loadAttempt();
        $questions = $this->questionsForAttempt($attempt);
        $totalQuestions = $questions->count();
        $currentQuestion = $questions->firstWhere('sort_order', $this->currentQuestionNumber)
            ?? $questions->first();

        $answeredQuestionIds = array_keys($this->selectedAnswers);

        return view('livewire.student.exam-runner', [
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'questions' => $questions,
            'totalQuestions' => $totalQuestions,
            'currentQuestion' => $currentQuestion,
            'answeredQuestionIds' => $answeredQuestionIds,
            'answeredCount' => count($answeredQuestionIds),
            'remainingSeconds' => $attempt->remainingSeconds(),
        ]);
    }

    private function loadAttempt(): ExamAttempt
    {
        return ExamAttempt::query()
            ->with(['exam.teacher', 'user'])
            ->findOrFail($this->attemptId);
    }

    /**
     * @return Collection<int, ExamQuestion>
     */
    private function questionsForAttempt(ExamAttempt $attempt): Collection
    {
        return $attempt->exam
            ->questions()
            ->with('options')
            ->orderBy('sort_order')
            ->get();
    }
}
