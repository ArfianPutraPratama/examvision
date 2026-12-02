<?php

namespace Tests\Feature;

use App\Livewire\Teacher\ExamParticipantsManager;
use App\Livewire\Teacher\ExamQuestionsManager;
use App\Livewire\Teacher\MonitoringDashboard;
use App\Livewire\Teacher\StudentDirectoryManager;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\DemoExamSeeder;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TeacherDashboardAndMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoExamSeeder::class);
    }

    public function test_teacher_can_create_add_questions_and_publish_exam(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $class = SchoolClass::query()->where('code', 'XII-IPA-1-DEMO')->firstOrFail();

        $response = $this->actingAs($teacher)->post(route('teacher.exams.store'), [
            'title' => 'Ujian Biologi Sel',
            'code' => 'bio-xii-01',
            'subject' => 'Biologi',
            'instructions' => 'Jawab dengan teliti.',
            'duration_minutes' => 50,
            'class_id' => $class->id,
        ]);

        $exam = Exam::query()->where('code', 'BIO-XII-01')->firstOrFail();
        $response->assertRedirect(route('teacher.exams.questions', $exam));

        // Tidak boleh publish jika belum ada soal
        $this->actingAs($teacher)
            ->post(route('teacher.exams.publish', $exam))
            ->assertSessionHasErrors('publish');

        Livewire::actingAs($teacher)
            ->test(ExamQuestionsManager::class, ['exam' => $exam])
            ->set('prompt', 'Organel sel yang berfungsi sebagai pusat respirasi seluler adalah ...')
            ->set('points', 10)
            ->set('optionA', 'Ribosom')
            ->set('optionB', 'Mitokondria')
            ->set('optionC', 'Lisosom')
            ->set('optionD', 'Badan Golgi')
            ->set('correctLabel', 'B')
            ->call('addQuestion')
            ->assertHasNoErrors();

        $this->actingAs($teacher)
            ->post(route('teacher.exams.publish', $exam))
            ->assertSessionHasNoErrors();

        $this->assertSame(Exam::STATUS_PUBLISHED, $exam->fresh()->status);
    }

    public function test_teacher_monitoring_focuses_participant_logs_audit_and_hides_answer_key(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $activeStudent = User::query()->where('identity_number', '2026003')->firstOrFail();

        $this->actingAs($teacher)
            ->get(route('teacher.monitoring', ['exam' => $exam->id]))
            ->assertOk()
            ->assertSee('Citra Lestari (DEMO)')
            ->assertSee('Kamera Placeholder');

        $component = Livewire::actingAs($teacher)
            ->test(MonitoringDashboard::class, ['examId' => $exam->id])
            ->call('selectParticipant', $activeStudent->id);

        $component->assertSee('Soal Aktif: Nomor #4');
        $component->assertSee('Kunci jawaban disembunyikan selama ujian sesuai kebijakan ujian.');
        $component->assertSee('Belum ada hasil inferensi');

        $this->assertDatabaseHas('teacher_access_logs', [
            'teacher_id' => $teacher->id,
            'exam_id' => $exam->id,
            'action' => 'focus_participant',
        ]);
    }

    public function test_offline_filter_count_includes_students_who_have_not_joined(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        $component = Livewire::actingAs($teacher)
            ->test(MonitoringDashboard::class, ['examId' => $exam->id]);
        $participants = $component->viewData('participants');
        $expectedCount = $participants->filter(fn (array $row): bool => $row['is_disconnected']
            || $row['attempt_status'] === ExamAttempt::STATUS_NOT_STARTED)->count();

        $this->assertGreaterThan($component->viewData('summary')['offline'], $expectedCount);
        $component->assertSee("Terputus / Belum ({$expectedCount})");
    }

    public function test_finished_attempt_does_not_show_online_status_or_a_stale_face_box(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $student = User::query()->where('identity_number', '2026003')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $attempt->update([
            'status' => ExamAttempt::STATUS_EXPIRED,
            'connection_status' => ExamAttempt::CONNECTION_ONLINE,
            'camera_status' => ExamAttempt::CAMERA_READY,
            'last_seen_at' => now(),
            'face_detected' => true,
            'face_count' => 1,
            'bounding_box' => ['x' => 20, 'y' => 10, 'width' => 60, 'height' => 80],
            'emotion_label' => 'happy',
            'emotion_confidence' => 0.84,
            'ai_captured_at' => now(),
        ]);

        $this->assertSame(ExamAttempt::CONNECTION_OFFLINE, $attempt->effectiveConnectionStatus());

        Livewire::actingAs($teacher)
            ->test(MonitoringDashboard::class, ['examId' => $exam->id])
            ->call('selectParticipant', $student->id)
            ->assertSee('Terputus')
            ->assertSee('Kamera Placeholder')
            ->assertSee('Belum ada prediksi wajah')
            ->assertDontSee('happy');
    }

    public function test_stale_reconnecting_attempt_is_offline_and_hides_its_last_prediction(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $student = User::query()->where('identity_number', '2026003')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $attempt->update([
            'status' => ExamAttempt::STATUS_IN_PROGRESS,
            'expires_at' => now()->addHour(),
            'connection_status' => ExamAttempt::CONNECTION_RECONNECTING,
            'camera_status' => ExamAttempt::CAMERA_READY,
            'last_seen_at' => now()->subMinutes(2),
            'face_detected' => true,
            'face_count' => 1,
            'bounding_box' => ['x' => 20, 'y' => 10, 'width' => 60, 'height' => 80],
            'emotion_label' => 'happy',
            'emotion_confidence' => 0.84,
            'ai_captured_at' => now(),
        ]);

        $this->assertSame(ExamAttempt::CONNECTION_OFFLINE, $attempt->effectiveConnectionStatus());

        Livewire::actingAs($teacher)
            ->test(MonitoringDashboard::class, ['examId' => $exam->id])
            ->call('selectParticipant', $student->id)
            ->assertSee('Terputus')
            ->assertSee('Kamera Placeholder')
            ->assertSee('Belum ada prediksi wajah')
            ->assertDontSee('happy');
    }

    public function test_teacher_can_switch_monitoring_exam_through_authorized_action(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $nextExam = Exam::query()->where('code', 'DEMO-INF-05')->firstOrFail();
        $otherTeachersExam = Exam::query()->where('code', 'DEMO-EKO-01')->firstOrFail();

        Livewire::actingAs($teacher)
            ->test(MonitoringDashboard::class, ['examId' => $exam->id])
            ->call('selectExam', $nextExam->id)
            ->assertSet('examId', $nextExam->id)
            ->assertSee($nextExam->code);

        Livewire::actingAs($teacher)
            ->test(MonitoringDashboard::class, ['examId' => $exam->id])
            ->call('selectExam', $otherTeachersExam->id)
            ->assertStatus(404);
    }

    public function test_teacher_cannot_access_or_monitor_another_teachers_exam(): void
    {
        $secondTeacher = User::query()->where('email', 'guru2@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        $this->actingAs($secondTeacher)
            ->get(route('teacher.exams.questions', $exam))
            ->assertForbidden();

        $this->actingAs($secondTeacher)
            ->get(route('teacher.exams.participants', $exam))
            ->assertForbidden();

        $this->actingAs($secondTeacher)
            ->post(route('teacher.exams.publish', $exam))
            ->assertForbidden();
    }

    public function test_stage_placeholders_api_endpoints_are_guarded(): void
    {
        config(['examvision.livekit.enabled' => false]);

        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        $this->postJson(route('api.livekit.token'), ['exam_id' => $exam->id])
            ->assertUnauthorized();

        $this->actingAs($student)
            ->postJson(route('api.livekit.token'), ['exam_id' => $exam->id])
            ->assertStatus(501)
            ->assertJson(['status' => 'not_enabled']);

    }

    public function test_teacher_sidebar_routes_render_successfully(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertSee('Ujian Aktif');
        $this->actingAs($teacher)->get(route('teacher.exams.index'))->assertOk()->assertSee($exam->code);
        $this->actingAs($teacher)
            ->get(route('teacher.students.index'))
            ->assertOk()
            ->assertSee('Daftarkan Siswa Baru')
            ->assertSee('Andi Pratama (DEMO)');
        $this->actingAs($teacher)
            ->get(route('teacher.participants.index'))
            ->assertOk()
            ->assertSee('Andi Pratama (DEMO)')
            ->assertSee('Siswa &amp; Kelas', false)
            ->assertDontSee('Daftarkan Siswa Baru');
        $this->actingAs($teacher)->get(route('teacher.exams.participants', $exam))->assertOk()->assertSee('Citra Lestari (DEMO)');
        $this->actingAs($teacher)->get(route('teacher.history'))->assertOk()->assertSee('Riwayat Pengerjaan Selesai');
    }

    public function test_livekit_token_endpoint_issues_scoped_jwt_when_enabled(): void
    {
        config([
            'examvision.livekit.enabled' => true,
            'examvision.livekit.url' => 'ws://127.0.0.1:7880',
            'examvision.livekit.api_key' => 'devkey',
            'examvision.livekit.api_secret' => 'secret_for_testing_livekit_jwt_signing_123456',
        ]);

        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $otherTeacher = User::query()->where('email', 'guru2@demo.examvision.local')->firstOrFail();

        $studentRes = $this->actingAs($student)
            ->postJson(route('api.livekit.token'), ['exam_id' => $exam->id])
            ->assertOk()
            ->assertJson(['status' => 'ok', 'identity' => "student-{$student->id}"]);

        $studentJwt = JWT::decode(
            $studentRes->json('token'),
            new Key('secret_for_testing_livekit_jwt_signing_123456', 'HS256')
        );
        $this->assertTrue($studentJwt->video->canPublish);
        $this->assertFalse($studentJwt->video->canSubscribe);

        $teacherRes = $this->actingAs($teacher)
            ->postJson(route('api.livekit.token'), ['exam_id' => $exam->id])
            ->assertOk()
            ->assertJson(['status' => 'ok', 'identity' => "teacher-{$teacher->id}"]);

        $teacherJwt = JWT::decode(
            $teacherRes->json('token'),
            new Key('secret_for_testing_livekit_jwt_signing_123456', 'HS256')
        );
        $this->assertFalse($teacherJwt->video->canPublish);
        $this->assertTrue($teacherJwt->video->canSubscribe);

        $this->actingAs($otherTeacher)
            ->postJson(route('api.livekit.token'), ['exam_id' => $exam->id])
            ->assertForbidden();
    }

    public function test_teacher_can_register_student_create_class_assign_and_reset_attempt(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        $directory = Livewire::actingAs($teacher)
            ->test(StudentDirectoryManager::class)
            ->set('newClassName', 'XII IPA 2')
            ->set('newClassCode', 'xii-ipa-2')
            ->call('createClass')
            ->assertHasNoErrors();

        // Buat kelas dengan kode kosong (auto-generate) maupun format dengan spasi / awalan KODE:
        $directory
            ->set('newClassName', 'XII IPS 1')
            ->set('newClassCode', '')
            ->call('createClass')
            ->assertHasNoErrors();

        $directory
            ->set('newClassName', 'XII IPS 2')
            ->set('newClassCode', 'KODE: XII IPS 2')
            ->call('createClass')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('classes', ['code' => 'XII-IPS-1', 'name' => 'XII IPS 1']);
        $this->assertDatabaseHas('classes', ['code' => 'XII-IPS-2', 'name' => 'XII IPS 2']);

        $directory
            ->set('newSeatNumber', 'pc-11')
            ->call('createSeat')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('teacher_seats', [
            'teacher_id' => $teacher->id,
            'seat_number' => 'PC-11',
        ]);

        $directory
            ->set('studentName', 'Siti Nurhaliza')
            ->set('identityNumber', '2026099')
            ->set('pin', 'rahasia99')
            ->set('className', 'XII IPA 2')
            ->set('seatNumber', 'PC-11')
            ->call('registerStudent')
            ->assertHasNoErrors()
            ->assertSee('Siti Nurhaliza');

        $newStudent = User::query()->where('identity_number', '2026099')->firstOrFail();

        Livewire::actingAs($teacher)
            ->test(ExamParticipantsManager::class, ['examId' => $exam->id])
            ->set('existingStudentId', $newStudent->id)
            ->call('assignExistingStudent')
            ->assertHasNoErrors()
            ->assertSee('Siti Nurhaliza');

        $this->assertTrue($exam->isAssignedToStudent($newStudent));

        // Guru keluar dulu lalu siswa baru bisa langsung login menggunakan kode ujian + NIS + PIN
        $this->post(route('logout'));
        $this->post(route('login.student'), [
            'exam_code' => 'DEMO-MAT-10',
            'identity_number' => '2026099',
            'password' => 'rahasia99',
        ])->assertRedirect(route('student.exams.index'));

        $this->post(route('logout'));

        // Guru bisa reset sesi attempt siswa yang sudah mulai/selesai
        $existingStudent = User::query()->where('identity_number', '2026003')->firstOrFail();
        $this->assertDatabaseHas('exam_attempts', [
            'exam_id' => $exam->id,
            'user_id' => $existingStudent->id,
        ]);

        Livewire::actingAs($teacher)
            ->test(ExamParticipantsManager::class, ['examId' => $exam->id])
            ->call('resetAttempt', $existingStudent->id)
            ->assertHasNoErrors();

        $this->assertNull(
            ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->where('user_id', $existingStudent->id)
                ->first()
        );

        // Guru bisa melepas penugasan siswa individu yang ditugaskan langsung
        Livewire::actingAs($teacher)
            ->test(ExamParticipantsManager::class, ['examId' => $exam->id])
            ->call('removeDirectStudent', $newStudent->id)
            ->assertHasNoErrors();

        $this->assertFalse($exam->fresh()->isAssignedToStudent($newStudent));
    }

    public function test_teacher_can_schedule_exam_with_hour_and_minute_and_set_draft(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $class = SchoolClass::query()->where('code', 'XII-IPA-1-DEMO')->firstOrFail();

        $startsAt = now()->addHours(2)->format('Y-m-d\TH:i');
        $endsAt = now()->addHours(3)->format('Y-m-d\TH:i');

        $this->actingAs($teacher)->post(route('teacher.exams.store'), [
            'title' => 'Ujian Kimia Terjadwal',
            'code' => 'KIM-XII-01',
            'subject' => 'Kimia',
            'duration_minutes' => 60,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'class_id' => $class->id,
        ])->assertRedirect();

        $exam = Exam::query()->where('code', 'KIM-XII-01')->firstOrFail();
        $this->assertNotNull($exam->starts_at);
        $this->assertNotNull($exam->ends_at);

        $newStart = now()->addHours(4)->format('Y-m-d\TH:i');
        $newEnd = now()->addHours(5)->format('Y-m-d\TH:i');

        $this->actingAs($teacher)
            ->patch(route('teacher.exams.schedule', $exam), [
                'duration_minutes' => 45,
                'starts_at' => $newStart,
                'ends_at' => $newEnd,
            ])
            ->assertRedirect();

        $exam->refresh();
        $this->assertSame(45, $exam->duration_minutes);
        $this->assertSame($newStart, $exam->starts_at->format('Y-m-d\TH:i'));

        $publishedExam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();
        $this->actingAs($teacher)
            ->post(route('teacher.exams.draft', $publishedExam))
            ->assertRedirect();

        $this->assertSame(Exam::STATUS_DRAFT, $publishedExam->fresh()->status);
    }

    public function test_teacher_can_type_manual_class_name_for_student_and_exam(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();

        // 1. Ketik nama kelas manual saat membuat ujian baru
        $this->actingAs($teacher)->post(route('teacher.exams.store'), [
            'title' => 'Ujian Jaringan Komputer',
            'code' => 'TKJ-XI-01',
            'duration_minutes' => 45,
            'class_name' => 'XI TKJ 1',
        ])->assertRedirect();

        $exam = Exam::query()->where('code', 'TKJ-XI-01')->firstOrFail();
        $tkjClass = SchoolClass::query()->where('name', 'XI TKJ 1')->firstOrFail();
        $this->assertDatabaseHas('exam_assignments', [
            'exam_id' => $exam->id,
            'class_id' => $tkjClass->id,
        ]);

        // 2. Ketik nama kelas manual baru saat mendaftarkan siswa di menu Siswa & Kelas
        Livewire::actingAs($teacher)
            ->test(StudentDirectoryManager::class)
            ->set('studentName', 'Rafi Ahmad')
            ->set('identityNumber', '2026123')
            ->set('pin', '9999')
            ->set('className', 'XI RPL 2')
            ->set('seatNumber', 'PC-05')
            ->call('registerStudent')
            ->assertHasNoErrors()
            ->assertSee('Rafi Ahmad')
            ->assertSee('XI RPL 2');

        $rplClass = SchoolClass::query()->where('name', 'XI RPL 2')->firstOrFail();
        $student = User::query()->where('identity_number', '2026123')->firstOrFail();

        $this->assertDatabaseHas('class_members', [
            'class_id' => $rplClass->id,
            'user_id' => $student->id,
            'seat_number' => 'PC-05',
        ]);

        // 3. Tugaskan kelas baru tersebut dari halaman Peserta dan pastikan siswa otomatis masuk daftar peserta
        Livewire::actingAs($teacher)
            ->test(ExamParticipantsManager::class, ['examId' => $exam->id])
            ->set('assignClassId', $rplClass->id)
            ->call('assignClass')
            ->assertHasNoErrors()
            ->assertSee('Rafi Ahmad');

        $this->assertTrue($exam->fresh()->isAssignedToStudent($student));
    }

    public function test_teacher_can_view_pin_directly_and_edit_student_via_pencil_modal(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();
        $otherTeacher = User::query()->where('email', 'guru2@demo.examvision.local')->firstOrFail();
        $exam = Exam::query()->where('code', 'DEMO-MAT-10')->firstOrFail();

        // 1. PIN login siswa langsung tampil di tabel Siswa & Kelas tanpa tombol Lihat, dan disembunyikan dari guru lain
        $directory = Livewire::actingAs($teacher)
            ->test(StudentDirectoryManager::class)
            ->set('studentName', 'Ahmad Fauzan')
            ->set('identityNumber', '2026077')
            ->set('pin', 'rahasia77')
            ->call('registerStudent')
            ->assertHasNoErrors()
            ->assertSee('rahasia77')
            ->assertSee('demo1234');

        $student = User::query()->where('identity_number', '2026077')->firstOrFail();
        $this->assertSame('rahasia77', $student->getReadableStudentPin());
        $this->assertArrayNotHasKey('student_pin_encrypted', $student->toArray());

        Livewire::actingAs($otherTeacher)
            ->test(StudentDirectoryManager::class)
            ->assertDontSee('rahasia77')
            ->call('editStudent', $student->id)
            ->assertSee('Anda tidak memiliki akses');

        // 2. Halaman Peserta tetap bersih tanpa kolom PIN Login
        $this->actingAs($teacher)
            ->get(route('teacher.participants.index', ['exam' => $exam->id]))
            ->assertOk()
            ->assertDontSee('PIN Login');

        // 3. Guru bisa klik edit siswa (ikon pensil) untuk mengubah nama, NIS, kelas, kursi, dan PIN login
        $directory
            ->call('editStudent', $student->id)
            ->assertSet('editStudentName', 'Ahmad Fauzan')
            ->assertSet('editPin', 'rahasia77')
            ->set('editStudentName', 'Ahmad Fauzan Edit')
            ->set('editIdentityNumber', '2026078')
            ->set('editClassName', 'XII IPA 1 (DEMO)')
            ->set('editSeatNumber', 'PC-02')
            ->set('editPin', 'pinbaru88')
            ->call('updateStudent')
            ->assertHasNoErrors()
            ->assertSee('Ahmad Fauzan Edit')
            ->assertSee('2026078')
            ->assertSee('PC-02')
            ->assertSee('pinbaru88');

        $this->assertSame('pinbaru88', $student->fresh()->getReadableStudentPin());

        $this->post(route('logout'));
        $this->post(route('login.student'), [
            'exam_code' => 'DEMO-MAT-10',
            'identity_number' => '2026078',
            'password' => 'pinbaru88',
        ])->assertRedirect(route('student.exams.index'));
    }

    public function test_student_directory_table_paginates_and_resets_page_on_search(): void
    {
        $teacher = User::query()->where('email', 'guru@demo.examvision.local')->firstOrFail();

        // DemoExamSeeder memiliki 10 siswa demo; tambah 2 siswa lagi agar total 12 siswa -> 2 halaman (10 per halaman)
        Livewire::actingAs($teacher)
            ->test(StudentDirectoryManager::class)
            ->set('studentName', 'Siswa Tambahan Satu')
            ->set('identityNumber', '2026201')
            ->set('pin', '1111')
            ->call('registerStudent')
            ->set('studentName', 'Siswa Tambahan Dua')
            ->set('identityNumber', '2026202')
            ->set('pin', '2222')
            ->call('registerStudent');

        $directory = Livewire::actingAs($teacher)
            ->test(StudentDirectoryManager::class)
            ->assertSee('Daftar Siswa Terdaftar (12)')
            ->assertSee('Hal 1 / 2')
            ->assertSee('Siswa Tambahan Dua')
            ->assertDontSee('Joko Prabowo (DEMO)');

        // Pindah ke halaman 2 untuk melihat 2 siswa terakhir (Intan & Joko)
        $directory
            ->call('setPage', 2)
            ->assertSee('Hal 2 / 2')
            ->assertSee('Joko Prabowo (DEMO)')
            ->assertDontSee('Siswa Tambahan Dua');

        // Pencarian mereset pagination ke halaman 1
        $directory
            ->set('search', 'Siswa Tambahan Satu')
            ->assertSee('Siswa Tambahan Satu')
            ->assertDontSee('Joko Prabowo (DEMO)');
    }
}
