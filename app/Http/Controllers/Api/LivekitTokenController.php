<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\LivekitTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class LivekitTokenController extends Controller
{
    /**
     * Issue a scoped LiveKit room token for authorized exam participants or teachers.
     */
    public function __invoke(Request $request, LivekitTokenService $tokenService): JsonResponse
    {
        $validated = $request->validate([
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
        ]);

        $exam = Exam::query()->findOrFail($validated['exam_id']);
        $this->authorize('view', $exam);

        if (! config('examvision.livekit.enabled')) {
            return response()->json([
                'status' => 'not_enabled',
                'stage' => 'tahap_3',
                'message' => 'LiveKit Server belum diaktifkan di .env (LIVEKIT_ENABLED=false).',
            ], 501);
        }

        try {
            $tokenData = $tokenService->createExamRoomToken($exam, $request->user());
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'missing_credentials',
                'message' => $e->getMessage(),
            ], 503);
        }

        return response()->json([
            'status' => 'ok',
            'url' => $tokenData['url'],
            'room' => $tokenData['room'],
            'identity' => $tokenData['identity'],
            'token' => $tokenData['token'],
            'ttl' => $tokenData['ttl'],
        ]);
    }
}
