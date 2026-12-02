<?php

namespace App\Services;

use App\Models\AttemptAnswer;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamEvent;
use App\Models\ExamQuestion;
use App\Models\QuestionOption;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExamAttemptService
{
    /**
     * Start a new attempt or resume an existing active attempt for a student.
     */
    public function startOrResume(Exam $exam, User $student): ExamAttempt
    {
        return DB::transaction(function () use ($exam, $student): ExamAttempt {
            $attempt = ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->where('user_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($attempt && $attempt->isFinished()) {
                return $attempt;
            }

            if ($attempt && $attempt->status === ExamAttempt::STATUS_IN_PROGRESS) {
                if ($attempt->hasTimeExpired()) {
                    return $this->finalize($attempt, ExamAttempt::STATUS_EXPIRED);
                }

                $attempt->update([
                    'connection_status' => ExamAttempt::CONNECTION_ONLINE,
                    'ai_model_key' => $attempt->ai_model_key ?? $exam->ai_model_key,
                    'last_seen_at' => now(),
                ]);

                $this->recordEvent($attempt, $student, 'resume', [
                    'current_question_number' => $attempt->current_question_number,
                ]);

                return $attempt->fresh();
            }

            $startedAt = now();
            $expiresAt = $startedAt->copy()->addMinutes($exam->duration_minutes);

            if ($exam->ends_at && $exam->ends_at->lt($expiresAt)) {
                $expiresAt = $exam->ends_at->copy();
            }

            $attempt = ExamAttempt::query()->updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'user_id' => $student->id,
                ],
                [
                    'status' => ExamAttempt::STATUS_IN_PROGRESS,
                    'started_at' => $startedAt,
                    'expires_at' => $expiresAt,
                    'current_question_number' => 1,
                    'answered_count' => 0,
                    'connection_status' => ExamAttempt::CONNECTION_ONLINE,
                    'camera_status' => ExamAttempt::CAMERA_NOT_REQUESTED,
                    'screen_share_status' => ExamAttempt::SCREEN_INACTIVE,
                    'ai_model_key' => $exam->ai_model_key,
                    'last_seen_at' => $startedAt,
                    'is_demo' => $exam->is_demo || $student->is_demo,
                ]
            );

            $this->recordEvent($attempt, $student, 'start', [
                'duration_minutes' => $exam->duration_minutes,
                'expires_at' => $expiresAt->toIso8601String(),
            ]);

            return $attempt;
        });
    }

    /**
     * Save or update a student's selected option for a question in an active attempt.
     */
    public function saveAnswer(ExamAttempt $attempt, ExamQuestion $question, int $optionId): AttemptAnswer
    {
        if ($question->exam_id !== $attempt->exam_id) {
            throw new InvalidArgumentException('Soal tidak termasuk dalam ujian ini.');
        }

        if ($attempt->hasTimeExpired()) {
            $this->finalize($attempt, ExamAttempt::STATUS_EXPIRED);
            throw new InvalidArgumentException('Waktu ujian telah habis.');
        }

        if ($attempt->isFinished()) {
            throw new InvalidArgumentException('Ujian sudah dikumpulkan dan tidak dapat diubah.');
        }

        $option = QuestionOption::query()
            ->where('id', $optionId)
            ->where('exam_question_id', $question->id)
            ->firstOrFail();

        return DB::transaction(function () use ($attempt, $question, $option): AttemptAnswer {
            $now = now();

            $answer = AttemptAnswer::query()->updateOrCreate(
                [
                    'exam_attempt_id' => $attempt->id,
                    'exam_question_id' => $question->id,
                ],
                [
                    'question_option_id' => $option->id,
                    'question_number' => $question->sort_order,
                    'answered_at' => $now,
                ]
            );

            $answeredCount = $attempt->answers()->whereNotNull('question_option_id')->count();

            $attempt->update([
                'current_question_number' => $question->sort_order,
                'answered_count' => $answeredCount,
                'connection_status' => ExamAttempt::CONNECTION_ONLINE,
                'last_seen_at' => $now,
            ]);

            $this->recordEvent($attempt, $attempt->user, 'answer_saved', [
                'question_number' => $question->sort_order,
                'answered_count' => $answeredCount,
            ]);

            return $answer;
        });
    }

    /**
     * Update current active question number and heartbeat connection state.
     */
    public function updateProgress(
        ExamAttempt $attempt,
        ?int $questionNumber = null,
        ?string $connectionStatus = null,
        ?string $cameraStatus = null,
        ?string $screenShareStatus = null
    ): ExamAttempt {
        $updates = ['last_seen_at' => now()];

        if ($questionNumber !== null && $questionNumber >= 1) {
            $updates['current_question_number'] = $questionNumber;
        }

        if ($connectionStatus !== null && in_array($connectionStatus, [
            ExamAttempt::CONNECTION_ONLINE,
            ExamAttempt::CONNECTION_RECONNECTING,
            ExamAttempt::CONNECTION_OFFLINE,
        ], true)) {
            $updates['connection_status'] = $connectionStatus;
        }

        if ($cameraStatus !== null && in_array($cameraStatus, [
            ExamAttempt::CAMERA_NOT_REQUESTED,
            ExamAttempt::CAMERA_READY,
            ExamAttempt::CAMERA_DENIED,
            ExamAttempt::CAMERA_DEMO_PLACEHOLDER,
            ExamAttempt::CAMERA_ERROR,
        ], true)) {
            $updates['camera_status'] = $cameraStatus;
        }

        if ($screenShareStatus !== null && in_array($screenShareStatus, [
            ExamAttempt::SCREEN_INACTIVE,
            ExamAttempt::SCREEN_ACTIVE,
            ExamAttempt::SCREEN_STOPPED,
            ExamAttempt::SCREEN_DEMO_PLACEHOLDER,
        ], true)) {
            $updates['screen_share_status'] = $screenShareStatus;
        }

        if (
            $connectionStatus === ExamAttempt::CONNECTION_OFFLINE
            || in_array($cameraStatus, [
                ExamAttempt::CAMERA_NOT_REQUESTED,
                ExamAttempt::CAMERA_DENIED,
                ExamAttempt::CAMERA_ERROR,
            ], true)
        ) {
            $updates = array_merge($updates, $this->clearedAiPredictionAttributes());
        }

        if ($attempt->hasTimeExpired()) {
            $attempt = $this->finalize($attempt, ExamAttempt::STATUS_EXPIRED);
            $updates['connection_status'] = ExamAttempt::CONNECTION_OFFLINE;
            $updates = array_merge($updates, $this->clearedAiPredictionAttributes());
            $attempt->update($updates);

            return $attempt->fresh();
        }

        $attempt->update($updates);

        return $attempt->fresh();
    }

    /**
     * Finalize an attempt (submitted or expired) and calculate score.
     */
    public function finalize(ExamAttempt $attempt, string $finalStatus = ExamAttempt::STATUS_SUBMITTED): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $finalStatus): ExamAttempt {
            $locked = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->isFinished()) {
                return $locked;
            }

            $questions = $locked->exam->questions()->with('options')->get();
            $answers = $locked->answers()->get()->keyBy('exam_question_id');

            $totalPoints = 0;
            $earnedPoints = 0;

            foreach ($questions as $question) {
                $totalPoints += $question->points;
                $answer = $answers->get($question->id);
                if (! $answer) {
                    continue;
                }

                $selected = $question->options->firstWhere('id', $answer->question_option_id);
                if ($selected && $selected->is_correct) {
                    $earnedPoints += $question->points;
                }
            }

            $score = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0.00;
            $answeredCount = $answers->whereNotNull('question_option_id')->count();

            $locked->update([
                'status' => $finalStatus,
                'connection_status' => ExamAttempt::CONNECTION_OFFLINE,
                'submitted_at' => now(),
                'answered_count' => $answeredCount,
                'score' => $score,
                'last_seen_at' => now(),
                ...$this->clearedAiPredictionAttributes(),
            ]);

            $this->recordEvent($locked, $locked->user, $finalStatus === ExamAttempt::STATUS_EXPIRED ? 'expired_auto_submit' : 'submit', [
                'answered_count' => $answeredCount,
            ]);

            return $locked->fresh();
        });
    }

    public function recordEvent(ExamAttempt $attempt, User $user, string $eventType, array $payload = []): ExamEvent
    {
        return ExamEvent::query()->create([
            'exam_attempt_id' => $attempt->id,
            'user_id' => $user->id,
            'event_type' => $eventType,
            'payload' => $payload,
            'occurred_at' => now(),
        ]);
    }

    private function clearedAiPredictionAttributes(): array
    {
        return [
            'face_detected' => false,
            'face_count' => null,
            'bounding_box' => null,
            'face_confidence' => null,
            'emotion_label' => null,
            'emotion_confidence' => null,
            'ai_captured_at' => null,
        ];
    }
}
