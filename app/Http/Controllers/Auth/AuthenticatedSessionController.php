<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StudentLoginRequest;
use App\Http\Requests\Auth\TeacherLoginRequest;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($user = $request->user()) {
            return redirect()->to($this->homeRouteFor($user));
        }

        return view('auth.login', [
            'demoExamCode' => 'DEMO-MAT-10',
        ]);
    }

    public function storeStudent(StudentLoginRequest $request): RedirectResponse
    {
        $examCode = strtoupper(trim($request->string('exam_code')->toString()));
        $identityNumber = trim($request->string('identity_number')->toString());
        $password = $request->string('password')->toString();

        $exam = Exam::query()->where('code', $examCode)->first();

        if (! $exam || ! $exam->isPublished()) {
            return back()
                ->withInput($request->only('exam_code', 'identity_number'))
                ->with('login_tab', 'student')
                ->withErrors(['exam_code' => 'Kode ujian tidak ditemukan atau belum dipublikasikan.']);
        }

        $student = User::query()
            ->where('identity_number', $identityNumber)
            ->where('role', User::ROLE_STUDENT)
            ->first();

        if (! $student || ! Hash::check($password, $student->password)) {
            return back()
                ->withInput($request->only('exam_code', 'identity_number'))
                ->with('login_tab', 'student')
                ->withErrors(['identity_number' => 'NIS atau PIN/password siswa tidak sesuai.']);
        }

        if (! $exam->isAssignedToStudent($student)) {
            return back()
                ->withInput($request->only('exam_code', 'identity_number'))
                ->with('login_tab', 'student')
                ->withErrors(['exam_code' => 'Akun siswa ini tidak terdaftar pada ujian tersebut.']);
        }

        if ($exam->isScheduledUpcoming()) {
            return back()
                ->withInput($request->only('exam_code', 'identity_number'))
                ->with('login_tab', 'student')
                ->withErrors([
                    'exam_code' => "Ujian {$exam->code} dijadwalkan mulai pada ".$exam->starts_at->format('d/m/Y H:i').' WIB.',
                ]);
        }

        if ($exam->isScheduleEnded() && ! $student->examAttempts()->where('exam_id', $exam->id)->exists()) {
            return back()
                ->withInput($request->only('exam_code', 'identity_number'))
                ->with('login_tab', 'student')
                ->withErrors([
                    'exam_code' => "Jadwal ujian {$exam->code} telah berakhir pada ".$exam->ends_at->format('d/m/Y H:i').' WIB.',
                ]);
        }

        Auth::login($student, remember: false);
        $request->session()->regenerate();
        $request->session()->put('active_exam_code', $exam->code);

        return redirect()->route('student.exams.index');
    }

    public function storeTeacher(TeacherLoginRequest $request): RedirectResponse
    {
        $identifier = mb_strtolower(trim($request->string('identifier')->toString()));
        $password = $request->string('password')->toString();

        $teacher = User::query()
            ->where('role', User::ROLE_TEACHER)
            ->where(function ($query) use ($identifier): void {
                $query->whereRaw('LOWER(email) = ?', [$identifier])
                    ->orWhereRaw('LOWER(identity_number) = ?', [$identifier]);
            })
            ->first();

        if (! $teacher || ! Hash::check($password, $teacher->password)) {
            return back()
                ->withInput($request->only('identifier'))
                ->with('login_tab', 'teacher')
                ->withErrors(['identifier' => 'Email/NIP atau password guru tidak sesuai.']);
        }

        Auth::login($teacher, remember: false);
        $request->session()->regenerate();

        return redirect()->route('teacher.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function homeRouteFor(User $user): string
    {
        return $user->isTeacher()
            ? route('teacher.dashboard')
            : route('student.exams.index');
    }
}
