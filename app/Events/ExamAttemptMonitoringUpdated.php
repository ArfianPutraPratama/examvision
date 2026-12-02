<?php

namespace App\Events;

use App\Models\ExamAttempt;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ExamAttemptMonitoringUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ExamAttempt $attempt) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('exam.'.$this->attempt->exam_id.'.monitoring')];
    }

    public function broadcastAs(): string
    {
        return 'attempt.monitoring.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'exam_id' => $this->attempt->exam_id,
            'attempt_id' => $this->attempt->id,
            'student_id' => $this->attempt->user_id,
            'status' => $this->attempt->status,
            'current_question_number' => $this->attempt->current_question_number,
            'answered_count' => $this->attempt->answered_count,
            'connection_status' => $this->attempt->effectiveConnectionStatus(),
            'camera_status' => $this->attempt->camera_status,
            'screen_share_status' => $this->attempt->screen_share_status,
            'remaining_seconds' => $this->attempt->remainingSeconds(),
            'updated_at' => $this->attempt->updated_at?->toIso8601String(),
        ];
    }
}
