<?php

namespace App\Livewire\Teacher;

use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\TeacherAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ExamParticipantsManager extends Component
{
    use AuthorizesRequests;

    public ?int $examId = null;

    // Form penugasan siswa/kelas yang sudah terdaftar
    public ?int $existingStudentId = null;

    public ?int $assignClassId = null;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function mount(?int $examId = null): void
    {
        $this->examId = $examId;

        $firstClass = SchoolClass::query()
            ->where('teacher_id', auth()->id())
            ->orderBy('name')
            ->first();

        $this->assignClassId = $firstClass?->id;
    }

    public function updatedExamId(): void
    {
        $this->reset(['statusMessage', 'errorMessage', 'existingStudentId']);
    }

    public function assignExistingStudent(TeacherAuditService $auditService): void
    {
        $exam = $this->resolveSelectedExam();
        if (! $exam) {
            return;
        }

        $this->authorize('update', $exam);

        $validated = $this->validate([
            'existingStudentId' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_STUDENT),
            ],
        ], [
            'existingStudentId.required' => 'Pilih siswa terlebih dahulu.',
        ]);

        $student = User::query()->findOrFail($validated['existingStudentId']);

        ExamAssignment::query()->firstOrCreate(
            [
                'exam_id' => $exam->id,
                'user_id' => $student->id,
            ],
            [
                'assigned_at' => now(),
            ]
        );

        $auditService->log(auth()->user(), 'assign_student', examId: $exam->id);

        $this->existingStudentId = null;
        $this->errorMessage = null;
        $this->statusMessage = "Siswa {$student->name} ditambahkan ke ujian {$exam->code}.";
    }

    public function assignClass(TeacherAuditService $auditService): void
    {
        $exam = $this->resolveSelectedExam();
        if (! $exam) {
            return;
        }

        $this->authorize('update', $exam);

        $validated = $this->validate([
            'assignClassId' => [
                'required',
                'integer',
                Rule::exists('classes', 'id')->where('teacher_id', auth()->id()),
            ],
        ], [
            'assignClassId.required' => 'Pilih kelas yang akan ditugaskan.',
        ]);

        $schoolClass = SchoolClass::query()->findOrFail($validated['assignClassId']);

        ExamAssignment::query()->firstOrCreate(
            [
                'exam_id' => $exam->id,
                'class_id' => $schoolClass->id,
                'user_id' => null,
            ],
            [
                'assigned_at' => now(),
            ]
        );

        $auditService->log(auth()->user(), 'assign_class', examId: $exam->id);

        $this->errorMessage = null;
        $this->statusMessage = "Seluruh siswa kelas {$schoolClass->name} ditugaskan ke ujian {$exam->code}.";
    }

    public function removeDirectStudent(int $studentId, TeacherAuditService $auditService): void
    {
        $exam = $this->resolveSelectedExam();
        if (! $exam) {
            return;
        }

        $this->authorize('update', $exam);

        $deleted = ExamAssignment::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $studentId)
            ->delete();

        if ($deleted === 0) {
            $this->errorMessage = 'Siswa ini terdaftar melalui penugasan kelas. Lepas penugasan kelas di atas jika ingin mencabut satu kelas.';

            return;
        }

        $auditService->log(auth()->user(), 'unassign_student', examId: $exam->id);
        $this->errorMessage = null;
        $this->statusMessage = 'Penugasan individu siswa telah dihapus dari ujian ini.';
    }

    public function removeClassAssignment(int $classId, TeacherAuditService $auditService): void
    {
        $exam = $this->resolveSelectedExam();
        if (! $exam) {
            return;
        }

        $this->authorize('update', $exam);

        ExamAssignment::query()
            ->where('exam_id', $exam->id)
            ->where('class_id', $classId)
            ->delete();

        $auditService->log(auth()->user(), 'unassign_class', examId: $exam->id);
        $this->errorMessage = null;
        $this->statusMessage = 'Penugasan kelas dihapus dari ujian ini.';
    }

    public function resetAttempt(int $studentId, TeacherAuditService $auditService): void
    {
        $exam = $this->resolveSelectedExam();
        if (! $exam) {
            return;
        }

        $this->authorize('update', $exam);

        $attempt = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $studentId)
            ->first();

        if (! $attempt) {
            return;
        }

        $auditService->log(auth()->user(), 'reset_attempt', examId: $exam->id, attemptId: $attempt->id);
        $attempt->delete();

        $this->errorMessage = null;
        $this->statusMessage = 'Sesi attempt siswa telah direset. Siswa dapat memulai ulang ujian.';
    }

    public function render(): View
    {
        $teacher = auth()->user();

        $exams = Exam::query()
            ->where('teacher_id', $teacher->id)
            ->orderByRaw("CASE status WHEN 'published' THEN 0 WHEN 'draft' THEN 1 ELSE 2 END")
            ->orderByDesc('updated_at')
            ->get();

        $exam = $this->resolveSelectedExam($exams);
        $classes = SchoolClass::query()
            ->where('teacher_id', $teacher->id)
            ->withCount('students')
            ->orderBy('name')
            ->get();

        if (! $exam) {
            return view('livewire.teacher.exam-participants-manager', [
                'exams' => $exams,
                'exam' => null,
                'classes' => $classes,
                'assignedClasses' => collect(),
                'directUserIds' => [],
                'students' => collect(),
                'availableStudents' => collect(),
                'attempts' => collect(),
            ]);
        }

        $this->authorize('monitor', $exam);
        $exam->loadCount('questions');

        $students = $exam->assignedStudentsQuery()->with('classes')->get();
        $assignedIds = $students->pluck('id')->all();

        $directUserIds = $exam->assignments()
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $assignedClasses = $exam->assignments()
            ->whereNotNull('class_id')
            ->with('schoolClass')
            ->get()
            ->pluck('schoolClass')
            ->filter();

        $availableStudents = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->whereNotIn('id', $assignedIds)
            ->orderBy('name')
            ->get();

        $attempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->get()
            ->keyBy('user_id');

        return view('livewire.teacher.exam-participants-manager', [
            'exams' => $exams,
            'exam' => $exam,
            'classes' => $classes,
            'assignedClasses' => $assignedClasses,
            'directUserIds' => $directUserIds,
            'students' => $students,
            'availableStudents' => $availableStudents,
            'attempts' => $attempts,
        ]);
    }

    /**
     * @param  Collection<int, Exam>|null  $exams
     */
    private function resolveSelectedExam(?Collection $exams = null): ?Exam
    {
        $list = $exams ?? Exam::query()->where('teacher_id', auth()->id())->get();

        if ($this->examId) {
            return $list->firstWhere('id', $this->examId);
        }

        $first = $list->firstWhere('status', Exam::STATUS_PUBLISHED) ?? $list->first();
        $this->examId = $first?->id;

        return $first;
    }
}
