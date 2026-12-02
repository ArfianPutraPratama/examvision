<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoExamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoExamSeeder::class);
    }

    public function test_login_page_displays_demo_notice_and_forms(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('ExamVision');
        $response->assertSee('Mode demo aktif');
        $response->assertSee('Masuk Siswa');
        $response->assertSee('Masuk Guru');
    }

    public function test_layout_exposes_the_runtime_reverb_app_key(): void
    {
        config(['broadcasting.connections.reverb.key' => 'runtime-reverb-key']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<meta name="reverb-app-key" content="runtime-reverb-key">', false);
    }

    public function test_demo_credentials_are_not_rendered_when_demo_mode_is_disabled(): void
    {
        config(['examvision.demo_mode' => false]);

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertDontSee('Mode demo aktif');
        $response->assertDontSee('fillDemoStudent');
        $response->assertDontSee('demo1234');
        $response->assertDontSee('DEMO-MAT-10');
    }

    public function test_student_can_login_with_valid_exam_code_and_credentials(): void
    {
        $response = $this->post(route('login.student'), [
            'exam_code' => 'demo-mat-10',
            'identity_number' => '2026001',
            'password' => 'demo1234',
        ]);

        $response->assertRedirect(route('student.exams.index'));
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isStudent());
    }

    public function test_student_cannot_login_with_draft_exam_or_wrong_pin(): void
    {
        $draftResponse = $this->post(route('login.student'), [
            'exam_code' => 'DEMO-INF-05',
            'identity_number' => '2026001',
            'password' => 'demo1234',
        ]);

        $draftResponse->assertSessionHasErrors('exam_code');
        $this->assertGuest();

        $wrongPinResponse = $this->post(route('login.student'), [
            'exam_code' => 'DEMO-MAT-10',
            'identity_number' => '2026001',
            'password' => 'salahpin',
        ]);

        $wrongPinResponse->assertSessionHasErrors('identity_number');
        $this->assertGuest();
    }

    public function test_student_not_assigned_to_exam_cannot_login_with_that_exam_code(): void
    {
        $outsider = User::factory()->student()->create([
            'identity_number' => '2026999',
        ]);

        $response = $this->post(route('login.student'), [
            'exam_code' => 'DEMO-MAT-10',
            'identity_number' => $outsider->identity_number,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('exam_code');
        $this->assertGuest();
    }

    public function test_teacher_can_login_and_role_isolation_is_enforced(): void
    {
        $teacherResponse = $this->post(route('login.teacher'), [
            'identifier' => 'guru@demo.examvision.local',
            'password' => 'password',
        ]);

        $teacherResponse->assertRedirect(route('teacher.dashboard'));
        $this->get(route('teacher.dashboard'))->assertOk();
        $this->get(route('student.exams.index'))->assertForbidden();

        $this->post(route('logout'))->assertRedirect(route('login'));

        $student = User::query()->where('identity_number', '2026001')->firstOrFail();
        $this->actingAs($student)->get(route('student.exams.index'))->assertOk();
        $this->actingAs($student)
            ->get(route('teacher.dashboard'))
            ->assertForbidden()
            ->assertSee('Keluar &amp; Ganti Akun', false);
    }

    public function test_teacher_can_login_with_nip_case_insensitively(): void
    {
        $response = $this->post(route('login.teacher'), [
            'identifier' => 'guru-demo-01',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('teacher.dashboard'));
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isTeacher());
    }
}
