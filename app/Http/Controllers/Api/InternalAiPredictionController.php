<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalAiPredictionController extends Controller
{
    /**
     * Receive facial expression estimation metadata from the Stage 4 AI service.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $expectedSecret = (string) config('examvision.ai_service.shared_secret');
        $providedSecret = (string) $request->header('X-ExamVision-Service-Secret', '');

        if ($expectedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json([
                'message' => 'Unauthorized AI service request.',
            ], 401);
        }

        if (! config('examvision.ai_service.enabled')) {
            return response()->json([
                'status' => 'disabled',
                'stage' => 'tahap_4',
                'message' => 'Layanan inferensi AI belum diaktifkan pada Tahap 1.',
            ], 501);
        }

        $validated = $request->validate([
            'exam_attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'predicted_label' => ['required', 'string', 'max:32'],
            'confidence' => ['required', 'numeric', 'between:0,1'],
            'face_detected' => ['required', 'boolean'],
            'captured_at' => ['required', 'date'],
        ]);

        return response()->json([
            'status' => 'accepted',
            'data' => $validated,
            'notice' => config('examvision.privacy.expression_label_notice'),
        ], 202);
    }
}
