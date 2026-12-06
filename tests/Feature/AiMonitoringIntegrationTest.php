<?php

namespace Tests\Feature;

use App\Events\AiPredictionUpdated;
use App\Livewire\Teacher\MonitoringDashboard;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Database\Seeders\DemoExamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AiMonitoringIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoExamSeeder::class);
    }

    public function test_student_frame_is_forwarded_without_persisting_the_image_and_metadata_is_broadcast(): void
    {
        $student = User::query()->where('identity_number', '2026003')->firstOrFail();
        $attempt = ExamAttempt::query()->where('user_id', $student->id)->firstOrFail();

        config([
            'examvision.ai_service.enabled' => true,
            'examvision.ai_service.url' => 'http://127.0.0.1:8001',
            'examvision.ai_service.shared_secret' => 'test-internal-secret',
        ]);
        Storage::fake('local');
        Event::fake([AiPredictionUpdated::class]);
        Http::fake([
            'http://127.0.0.1:8001/predict-frame' => Http::response([
                'face_detected' => true,
                'face_count' => 1,
                'bounding_box' => ['x' => 20, 'y' => 10, 'width' => 60, 'height' => 80],
                'face_confidence' => 0.91,
                'emotion' => 'happy',
                'emotion_confidence' => 0.84,
                'image_width' => 640,
                'image_height' => 360,
                'model_key' => 'vggface-fer2013',
            ]),
        ]);

        $this->actingAs($student)
            ->post(route('api.student.attempts.ai.frame', $attempt), [
                'frame' => UploadedFile::fake()->image('sample.jpg', 10, 10),
                'stream_id' => 'test-stream',
                'timestamp_ms' => 100,
            ])
            ->assertOk()
            ->assertJson([
                'face_detected' => true,
                'emotion' => 'happy',
                'emotion_confidence' => 0.84,
            ]);

        $this->assertSame('happy', $attempt->fresh()->emotion_label);
        $this->assertSame(1, $attempt->fresh()->face_count);
        $this->assertSame(640, $attempt->fresh()->bounding_box['image_width']);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'http://127.0.0.1:8001/predict-frame'
            && $request->hasHeader('X-ExamVision-Service-Secret', 'test-internal-secret'));
        Event::assertDispatched(AiPredictionUpdated::class);
    }

    public function test_student_cannot_submit_an_ai_frame_for_another_students_attempt(): void
    {
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $otherAttempt = ExamAttempt::query()
            ->where('user_id', User::query()->where('identity_number', '2026003')->value('id'))
            ->firstOrFail();

        $this->actingAs($student)
            ->post(route('api.student.attempts.ai.frame', $otherAttempt), [
                'frame' => UploadedFile::fake()->image('sample.jpg', 10, 10),
                'stream_id' => 'test-stream',
                'timestamp_ms' => 100,
            ])
            ->assertForbidden();
    }

    public function test_ai_capacity_rejection_instructs_the_browser_to_retry(): void
    {
        $student = User::query()->where('identity_number', '2026003')->firstOrFail();
        $attempt = ExamAttempt::query()->where('user_id', $student->id)->firstOrFail();

        config([
            'examvision.ai_service.enabled' => true,
            'examvision.ai_service.url' => 'http://127.0.0.1:8001',
            'examvision.ai_service.shared_secret' => 'test-internal-secret',
        ]);
        Http::fake([
            'http://127.0.0.1:8001/predict-frame' => Http::response([
                'detail' => 'AI stream capacity reached.',
            ], 429),
        ]);

        $this->actingAs($student)
            ->post(route('api.student.attempts.ai.frame', $attempt), [
                'frame' => UploadedFile::fake()->image('sample.jpg', 10, 10),
                'stream_id' => 'capacity-test-stream',
                'timestamp_ms' => 100,
            ])
            ->assertStatus(429)
            ->assertHeader('Retry-After', '30')
            ->assertJson([
                'message' => 'Kapasitas AI sedang penuh. Pengiriman frame akan dicoba kembali otomatis.',
            ]);
    }

    public function test_teacher_cannot_select_a_model_until_its_assets_are_available(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        config(['examvision.ai_service.models.vggface-rafdb.available' => false]);

        Livewire::actingAs($teacher)
            ->test(MonitoringDashboard::class, ['examId' => $exam->id])
            ->set('aiModelKey', 'vggface-rafdb')
            ->call('updateAiModel')
            ->assertHasErrors('aiModelKey');

        $this->assertSame('vggface-fer2013', $exam->fresh()->ai_model_key);
    }

    public function test_teacher_can_select_balanced_rafdb_for_an_exam(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        Livewire::actingAs($teacher)
            ->test(MonitoringDashboard::class, ['examId' => $exam->id])
            ->assertSee('VGG-Face Balanced RAF-DB')
            ->set('aiModelKey', 'vggface-rafdb')
            ->call('updateAiModel')
            ->assertHasNoErrors('aiModelKey');

        $this->assertSame('vggface-rafdb', $exam->fresh()->ai_model_key);
    }
}
