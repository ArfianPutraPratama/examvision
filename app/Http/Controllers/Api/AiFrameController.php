<?php

namespace App\Http\Controllers\Api;

use App\Events\AiPredictionUpdated;
use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiFrameController extends Controller
{
    public function __invoke(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->authorize('answer', $attempt);

        $validated = $request->validate([
            'frame' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'max:2048'],
            'stream_id' => ['required', 'string', 'alpha_dash', 'max:100'],
            'timestamp_ms' => ['required', 'integer', 'min:0'],
        ]);

        $modelKey = $attempt->ai_model_key ?? $attempt->exam->ai_model_key;
        $model = config("examvision.ai_service.models.{$modelKey}");
        $baseUrl = rtrim((string) config('examvision.ai_service.url'), '/');
        $secret = (string) config('examvision.ai_service.shared_secret');

        if (! config('examvision.ai_service.enabled') || ! $model || ! $model['available'] || $secret === '') {
            return response()->json([
                'message' => 'AI inference service or selected model is not enabled.',
            ], 503);
        }

        try {
            $file = $request->file('frame');
            $response = Http::connectTimeout(3)
                ->timeout(60)
                ->withHeader('X-ExamVision-Service-Secret', $secret)
                ->attach('image', $file->getContent(), 'sample.jpg')
                ->post($baseUrl.'/predict-frame', [
                    'stream_id' => 'attempt-'.$attempt->id.'-'.$validated['stream_id'],
                    'timestamp_ms' => $validated['timestamp_ms'],
                    'model_key' => $modelKey,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('AI inference service connection failed.', [
                'exam_attempt_id' => $attempt->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'AI inference service is unavailable.'], 503);
        }

        if (! $response->successful()) {
            Log::warning('AI inference service rejected a frame.', [
                'exam_attempt_id' => $attempt->id,
                'status' => $response->status(),
            ]);

            if ($response->status() === 429) {
                return response()->json([
                    'message' => 'Kapasitas AI sedang penuh. Pengiriman frame akan dicoba kembali otomatis.',
                ], 429, ['Retry-After' => '30']);
            }

            $status = in_array($response->status(), [409, 413], true)
                ? $response->status()
                : 503;

            return response()->json(['message' => 'AI inference service could not process this frame.'], $status);
        }

        $prediction = $response->json();
        $requiredKeys = [
            'face_detected',
            'face_count',
            'bounding_box',
            'face_confidence',
            'emotion',
            'emotion_confidence',
            'image_width',
            'image_height',
            'model_key',
        ];
        if (! is_array($prediction)
            || array_diff($requiredKeys, array_keys($prediction))
            || $prediction['model_key'] !== $modelKey
            || ! is_bool($prediction['face_detected'])
            || ! is_int($prediction['face_count'])
            || $prediction['face_count'] < 0
            || ! is_numeric($prediction['image_width'])
            || ! is_numeric($prediction['image_height'])
            || $prediction['image_width'] < 1
            || $prediction['image_height'] < 1
            || ! $this->isValidConfidence($prediction['face_confidence'])
            || ! $this->isValidConfidence($prediction['emotion_confidence'])
            || ($prediction['face_detected'] && (
                $prediction['face_count'] < 1
                || $prediction['face_confidence'] === null
                || $prediction['emotion_confidence'] === null
            ))
            || (! $prediction['face_detected'] && (
                $prediction['face_count'] !== 0
                || $prediction['face_confidence'] !== null
                || $prediction['emotion_confidence'] !== null
                || $prediction['emotion'] !== null
            ))
        ) {
            Log::error('AI inference service returned an invalid prediction payload.', [
                'exam_attempt_id' => $attempt->id,
            ]);

            return response()->json(['message' => 'AI inference service returned invalid metadata.'], 502);
        }

        $boundingBox = $prediction['bounding_box'];
        if ($prediction['face_detected'] && (
            ! is_array($boundingBox)
            || ! isset($boundingBox['x'], $boundingBox['y'], $boundingBox['width'], $boundingBox['height'])
            || ! is_numeric($boundingBox['x'])
            || ! is_numeric($boundingBox['y'])
            || ! is_numeric($boundingBox['width'])
            || ! is_numeric($boundingBox['height'])
            || $boundingBox['x'] < 0
            || $boundingBox['y'] < 0
            || $boundingBox['width'] < 1
            || $boundingBox['height'] < 1
            || $prediction['image_width'] < $boundingBox['x'] + $boundingBox['width']
            || $prediction['image_height'] < $boundingBox['y'] + $boundingBox['height']
            || ! in_array($prediction['emotion'], config('examvision.ai_service.class_names'), true)
        )) {
            return response()->json(['message' => 'AI inference service returned invalid face metadata.'], 502);
        }
        if (! $prediction['face_detected']) {
            if ($boundingBox !== null) {
                return response()->json(['message' => 'AI inference service returned invalid no-face metadata.'], 502);
            }
            $boundingBox = null;
        } else {
            $boundingBox['image_width'] = (int) $prediction['image_width'];
            $boundingBox['image_height'] = (int) $prediction['image_height'];
        }

        $attempt->update([
            'face_detected' => (bool) $prediction['face_detected'],
            'face_count' => (int) $prediction['face_count'],
            'bounding_box' => $boundingBox,
            'face_confidence' => $prediction['face_confidence'],
            'emotion_label' => $prediction['emotion'],
            'emotion_confidence' => $prediction['emotion_confidence'],
            'ai_model_key' => $modelKey,
            'ai_captured_at' => now(),
        ]);
        $attempt->refresh();

        event(new AiPredictionUpdated($attempt));

        return response()->json([
            'face_detected' => $attempt->face_detected,
            'face_count' => $attempt->face_count,
            'bounding_box' => $attempt->bounding_box,
            'face_confidence' => $attempt->face_confidence,
            'emotion' => $attempt->emotion_label,
            'emotion_confidence' => $attempt->emotion_confidence,
            'model_key' => $attempt->ai_model_key,
            'captured_at' => $attempt->ai_captured_at?->toIso8601String(),
        ]);
    }

    private function isValidConfidence(mixed $value): bool
    {
        return $value === null || (is_numeric($value) && $value >= 0 && $value <= 1);
    }
}
