<?php

namespace App\Events;

use App\Models\ExamAttempt;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AiPredictionUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ExamAttempt $attempt) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('exam.'.$this->attempt->exam_id.'.monitoring')];
    }

    public function broadcastAs(): string
    {
        return 'ai.prediction.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'exam_id' => $this->attempt->exam_id,
            'attempt_id' => $this->attempt->id,
            'student_id' => $this->attempt->user_id,
            'face_detected' => (bool) $this->attempt->face_detected,
            'face_count' => $this->attempt->face_count,
            'bounding_box' => $this->attempt->bounding_box,
            'image_width' => data_get($this->attempt->bounding_box, 'image_width'),
            'image_height' => data_get($this->attempt->bounding_box, 'image_height'),
            'face_confidence' => $this->attempt->face_confidence,
            'emotion' => $this->attempt->emotion_label,
            'emotion_confidence' => $this->attempt->emotion_confidence,
            'model_key' => $this->attempt->ai_model_key,
            'captured_at' => $this->attempt->ai_captured_at?->toIso8601String(),
        ];
    }
}
