<?php

namespace Tests\Feature;

use App\Livewire\Student\ExamRunner;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Database\Seeders\DemoExamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentExamFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoExamSeeder::class);
    }

    public function test_student_root_redirects_to_exam_list(): void
    {
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();

        $this->actingAs($student)
            ->get('/student')
            ->assertRedirect(route('student.exams.index'));
    }

    public function test_student_can_open_lobby_start_exam_and_persist_answers_across_refresh(): void
    {
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $firstQuestion = $exam->questions()->with('options')->orderBy('sort_order')->firstOrFail();
        $secondQuestion = $exam->questions()->with('options')->orderBy('sort_order')->skip(1)->firstOrFail();

        $this->actingAs($student)
            ->get(route('student.exams.lobby', $exam))
            ->assertOk()
            ->assertSee($exam->title)
            ->assertSee('DATA DEMO')
            ->assertSee('Aktifkan Kamera');

        $startResponse = $this->actingAs($student)
            ->post(route('student.exams.start', $exam));

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $startResponse->assertRedirect(route('student.attempts.show', $attempt));

        $optionOne = $firstQuestion->options->firstWhere('label', 'B');
        $optionTwo = $secondQuestion->options->firstWhere('label', 'A');

        Livewire::actingAs($student)
            ->test(ExamRunner::class, ['attempt' => $attempt])
            ->call('selectOption', $firstQuestion->id, $optionOne->id)
            ->call('goToQuestion', 2)
            ->call('selectOption', $secondQuestion->id, $optionTwo->id);

        $this->assertDatabaseHas('attempt_answers', [
            'exam_attempt_id' => $attempt->id,
            'exam_question_id' => $firstQuestion->id,
            'question_option_id' => $optionOne->id,
        ]);

        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attempt->id,
            'answered_count' => 2,
            'current_question_number' => 2,
        ]);

        // Simulasikan refresh halaman: mount ulang komponen harus memulihkan jawaban & posisi soal
        Livewire::actingAs($student)
            ->test(ExamRunner::class, ['attempt' => $attempt->fresh()])
            ->assertSet('currentQuestionNumber', 2)
            ->assertSet("selectedAnswers.{$firstQuestion->id}", $optionOne->id)
            ->assertSet("selectedAnswers.{$secondQuestion->id}", $optionTwo->id)
            ->dispatch('exam-camera-status-changed', status: ExamAttempt::CAMERA_READY, message: 'Kamera aktif.')
            ->dispatch('exam-screen-status-changed', status: ExamAttempt::SCREEN_ACTIVE, message: 'Layar aktif.');

        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attempt->id,
            'camera_status' => ExamAttempt::CAMERA_READY,
            'screen_share_status' => ExamAttempt::SCREEN_ACTIVE,
        ]);
    }

    public function test_student_can_autosave_via_json_endpoint_and_submit_exam(): void
    {
        $student = User::query()->where('identity_number', '2026002')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $firstQuestion = $exam->questions()->with('options')->orderBy('sort_order')->firstOrFail();
        $chosenOption = $firstQuestion->options->firstWhere('label', 'B');

        $this->actingAs($student)->post(route('student.exams.start', $exam));

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->actingAs($student)
            ->putJson(route('student.attempts.answers.save', [$attempt, $firstQuestion]), [
                'option_id' => $chosenOption->id,
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'saved',
                'answered_count' => 1,
            ]);

        $this->actingAs($student)
            ->post(route('student.attempts.submit', $attempt))
            ->assertRedirect(route('student.attempts.show', $attempt));

        $attempt->refresh();
        $this->assertSame(ExamAttempt::STATUS_SUBMITTED, $attempt->status);
        $this->assertNotNull($attempt->submitted_at);

        // Setelah submit, attempt tidak bisa diubah lagi
        $this->actingAs($student)
            ->putJson(route('student.attempts.answers.save', [$attempt, $firstQuestion]), [
                'option_id' => $chosenOption->id,
            ])
            ->assertForbidden();
    }

    public function test_expired_attempt_is_automatically_finalized(): void
    {
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        $this->actingAs($student)->post(route('student.exams.start', $exam));

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $attempt->update([
            'expires_at' => now()->subMinute(),
        ]);

        Livewire::actingAs($student)
            ->test(ExamRunner::class, ['attempt' => $attempt->fresh()])
            ->assertSee('Waktu Ujian Berakhir');

        $this->assertSame(ExamAttempt::STATUS_EXPIRED, $attempt->fresh()->status);
    }

    public function test_offline_heartbeat_clears_the_last_ai_prediction_and_media_status(): void
    {
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        $this->actingAs($student)->post(route('student.exams.start', $exam));

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->firstOrFail();
        $attempt->update([
            'camera_status' => ExamAttempt::CAMERA_READY,
            'screen_share_status' => ExamAttempt::SCREEN_ACTIVE,
            'face_detected' => true,
            'face_count' => 1,
            'bounding_box' => ['x' => 20, 'y' => 10, 'width' => 60, 'height' => 80],
            'face_confidence' => 0.91,
            'emotion_label' => 'happy',
            'emotion_confidence' => 0.84,
            'ai_captured_at' => now(),
        ]);

        $this->actingAs($student)
            ->post(route('student.attempts.heartbeat', $attempt), [
                'connection_status' => ExamAttempt::CONNECTION_OFFLINE,
                'camera_status' => ExamAttempt::CAMERA_NOT_REQUESTED,
                'screen_share_status' => ExamAttempt::SCREEN_STOPPED,
            ])
            ->assertOk()
            ->assertJson([
                'connection_status' => ExamAttempt::CONNECTION_OFFLINE,
                'camera_status' => ExamAttempt::CAMERA_NOT_REQUESTED,
                'screen_share_status' => ExamAttempt::SCREEN_STOPPED,
            ]);

        $attempt->refresh();
        $this->assertFalse($attempt->face_detected);
        $this->assertNull($attempt->bounding_box);
        $this->assertNull($attempt->emotion_label);
        $this->assertNull($attempt->ai_captured_at);
    }

    public function test_expired_attempt_applies_page_exit_media_statuses(): void
    {
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        $this->actingAs($student)->post(route('student.exams.start', $exam));

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->firstOrFail();
        $attempt->update([
            'expires_at' => now()->subSecond(),
            'camera_status' => ExamAttempt::CAMERA_READY,
            'screen_share_status' => ExamAttempt::SCREEN_ACTIVE,
            'face_detected' => true,
            'bounding_box' => ['x' => 20, 'y' => 10, 'width' => 60, 'height' => 80],
            'emotion_label' => 'happy',
            'ai_captured_at' => now(),
        ]);

        $this->actingAs($student)
            ->post(route('student.attempts.heartbeat', $attempt), [
                'connection_status' => ExamAttempt::CONNECTION_OFFLINE,
                'camera_status' => ExamAttempt::CAMERA_NOT_REQUESTED,
                'screen_share_status' => ExamAttempt::SCREEN_STOPPED,
            ])
            ->assertOk()
            ->assertJson([
                'status' => ExamAttempt::STATUS_EXPIRED,
                'connection_status' => ExamAttempt::CONNECTION_OFFLINE,
                'camera_status' => ExamAttempt::CAMERA_NOT_REQUESTED,
                'screen_share_status' => ExamAttempt::SCREEN_STOPPED,
            ]);

        $attempt->refresh();
        $this->assertSame(ExamAttempt::STATUS_EXPIRED, $attempt->status);
        $this->assertFalse($attempt->face_detected);
        $this->assertNull($attempt->bounding_box);
        $this->assertNull($attempt->emotion_label);
    }

    public function test_student_only_sees_exams_within_active_schedule(): void
    {
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $activeExam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $upcomingExam = Exam::query()->where('code', 'DEMO-INF-05')->firstOrFail();

        $upcomingExam->update([
            'status' => Exam::STATUS_PUBLISHED,
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
        ]);

        // Pada daftar ujian siswa, hanya DEMO-MAT-10 yang tampil (DEMO-INF-05 belum masuk jadwal)
        $this->actingAs($student)
            ->get(route('student.exams.index'))
            ->assertOk()
            ->assertSee($activeExam->code)
            ->assertDontSee($upcomingExam->code);

        // Siswa juga tidak bisa start atau login langsung memakai kode ujian yang belum mulai
        $this->actingAs($student)
            ->post(route('student.exams.start', $upcomingExam))
            ->assertForbidden();

        $this->post(route('logout'));
        $this->post(route('login.student'), [
            'exam_code' => $upcomingExam->code,
            'identity_number' => '2026001',
            'password' => 'demo1234',
        ])->assertSessionHasErrors('exam_code');
    }

    public function test_student_exam_list_is_scoped_to_the_exam_code_used_for_login(): void
    {
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $selectedExam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $otherExam = Exam::query()->where('code', 'DEMO-INF-05')->firstOrFail();

        $otherExam->update([
            'status' => Exam::STATUS_PUBLISHED,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
        ]);

        $this->actingAs($student)
            ->withSession(['active_exam_code' => $selectedExam->code])
            ->get(route('student.exams.index'))
            ->assertOk()
            ->assertSee($selectedExam->code)
            ->assertDontSee($otherExam->code);
    }
}
