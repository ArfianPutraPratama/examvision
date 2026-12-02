<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreExamRequest;
use App\Http\Requests\Teacher\UpdateExamScheduleRequest;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\SchoolClass;
use App\Services\TeacherAuditService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TeacherExamController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user();

        $exams = Exam::query()
            ->where('teacher_id', $teacher->id)
            ->withCount('questions')
            ->with('assignments.schoolClass')
            ->orderByDesc('updated_at')
            ->get();

        $classes = SchoolClass::query()
            ->where('teacher_id', $teacher->id)
            ->withCount('students')
            ->orderBy('name')
            ->get();

        return view('teacher.exams.index', [
            'exams' => $exams,
            'classes' => $classes,
        ]);
    }

    public function store(StoreExamRequest $request, TeacherAuditService $auditService): RedirectResponse
    {
        $teacher = $request->user();
        $validated = $request->validated();

        $exam = Exam::query()->create([
            'teacher_id' => $teacher->id,
            'title' => $validated['title'],
            'code' => $validated['code'],
            'subject' => $validated['subject'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'duration_minutes' => (int) $validated['duration_minutes'],
            'starts_at' => ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null,
            'ends_at' => ! empty($validated['ends_at']) ? Carbon::parse($validated['ends_at']) : null,
            'status' => Exam::STATUS_DRAFT,
            'allow_teacher_answer_key' => (bool) ($validated['allow_teacher_answer_key'] ?? false),
            'show_score_after_submit' => (bool) ($validated['show_score_after_submit'] ?? false),
            'is_demo' => false,
        ]);

        $targetClass = null;
        if (! empty($validated['class_name'])) {
            $targetClass = SchoolClass::resolveOrCreateForTeacher($teacher, $validated['class_name']);
        } elseif (! empty($validated['class_id'])) {
            $targetClass = SchoolClass::query()
                ->whereKey($validated['class_id'])
                ->where('teacher_id', $teacher->id)
                ->first();
        }

        if ($targetClass) {
            ExamAssignment::query()->create([
                'exam_id' => $exam->id,
                'class_id' => $targetClass->id,
                'assigned_at' => now(),
            ]);
        }

        $auditService->log($teacher, 'create_exam', examId: $exam->id, request: $request);

        $redirect = redirect()
            ->route('teacher.exams.questions', $exam)
            ->with('status', 'Ujian berhasil dibuat. Tambahkan minimal 1 soal sebelum mempublikasikan.');

        if ($conflict = $this->findScheduleConflict($exam)) {
            $redirect->with('warning', $conflict);
        }

        return $redirect;
    }

    public function updateSchedule(
        UpdateExamScheduleRequest $request,
        Exam $exam,
        TeacherAuditService $auditService
    ): RedirectResponse {
        $this->authorize('update', $exam);
        $validated = $request->validated();

        $exam->update([
            'duration_minutes' => (int) $validated['duration_minutes'],
            'starts_at' => ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null,
            'ends_at' => ! empty($validated['ends_at']) ? Carbon::parse($validated['ends_at']) : null,
        ]);

        $auditService->log($request->user(), 'update_exam_schedule', examId: $exam->id, request: $request);

        $redirect = back()->with('status', "Jadwal ujian {$exam->code} berhasil diperbarui.");
        if ($conflict = $this->findScheduleConflict($exam->fresh())) {
            $redirect->with('warning', $conflict);
        }

        return $redirect;
    }

    public function publish(Request $request, Exam $exam, TeacherAuditService $auditService): RedirectResponse
    {
        $this->authorize('publish', $exam);

        if ($exam->questions()->count() === 0) {
            return back()->withErrors([
                'publish' => 'Ujian harus memiliki minimal 1 soal pilihan ganda sebelum dipublikasikan.',
            ]);
        }

        $exam->update([
            'status' => Exam::STATUS_PUBLISHED,
        ]);

        $auditService->log($request->user(), 'publish_exam', examId: $exam->id, request: $request);

        $redirect = back()->with('status', "Ujian {$exam->code} berhasil dipublikasikan.");
        if ($conflict = $this->findScheduleConflict($exam->fresh())) {
            $redirect->with('warning', $conflict);
        }

        return $redirect;
    }

    public function setDraft(Request $request, Exam $exam, TeacherAuditService $auditService): RedirectResponse
    {
        $this->authorize('publish', $exam);

        $exam->update([
            'status' => Exam::STATUS_DRAFT,
        ]);

        $auditService->log($request->user(), 'set_exam_draft', examId: $exam->id, request: $request);

        return back()->with('status', "Ujian {$exam->code} dikembalikan ke status Draft (disembunyikan dari siswa).");
    }

    public function questions(Exam $exam): View
    {
        $this->authorize('update', $exam);

        return view('teacher.exams.questions', [
            'exam' => $exam,
        ]);
    }

    public function students(Request $request, TeacherAuditService $auditService): View
    {
        $auditService->log($request->user(), 'view_students_directory', request: $request);

        return view('teacher.students.index');
    }

    public function participantsOverview(Request $request, TeacherAuditService $auditService): View
    {
        $exams = $this->teacherExamsOrdered($request->user()->id);
        $requestedExamId = $request->integer('exam');
        $selectedExam = $requestedExamId
            ? $exams->firstWhere('id', $requestedExamId)
            : ($exams->firstWhere('status', Exam::STATUS_PUBLISHED) ?? $exams->first());

        return $this->renderParticipantsView($request, $selectedExam, $exams, $auditService);
    }

    public function participants(Request $request, Exam $exam, TeacherAuditService $auditService): View
    {
        $this->authorize('monitor', $exam);

        $exams = $this->teacherExamsOrdered($request->user()->id);

        return $this->renderParticipantsView($request, $exam, $exams, $auditService);
    }

    public function monitoring(Request $request, TeacherAuditService $auditService): View
    {
        $teacher = $request->user();
        $exams = $this->teacherExamsOrdered($teacher->id);

        $requestedExamId = $request->integer('exam');
        $selectedExam = $requestedExamId
            ? $exams->firstWhere('id', $requestedExamId)
            : ($exams->firstWhere('status', Exam::STATUS_PUBLISHED) ?? $exams->first());

        $auditService->log($teacher, 'view_monitoring', examId: $selectedExam?->id, request: $request);

        return view('teacher.monitoring', [
            'exams' => $exams,
            'selectedExam' => $selectedExam,
        ]);
    }

    /**
     * @return Collection<int, Exam>
     */
    private function teacherExamsOrdered(int $teacherId): Collection
    {
        return Exam::query()
            ->where('teacher_id', $teacherId)
            ->orderByRaw("CASE status WHEN 'published' THEN 0 WHEN 'draft' THEN 1 ELSE 2 END")
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @param  Collection<int, Exam>  $exams
     */
    private function renderParticipantsView(
        Request $request,
        ?Exam $exam,
        Collection $exams,
        TeacherAuditService $auditService
    ): View {
        $auditService->log($request->user(), 'view_exam_participants', examId: $exam?->id, request: $request);

        return view('teacher.exams.participants', [
            'exam' => $exam,
            'exams' => $exams,
        ]);
    }

    private function findScheduleConflict(Exam $exam): ?string
    {
        $classIds = $exam->assignments()->whereNotNull('class_id')->pluck('class_id');
        if ($classIds->isEmpty()) {
            return null;
        }

        $others = Exam::query()
            ->where('teacher_id', $exam->teacher_id)
            ->whereKeyNot($exam->id)
            ->where('status', Exam::STATUS_PUBLISHED)
            ->whereHas('assignments', fn ($q) => $q->whereIn('class_id', $classIds))
            ->get();

        foreach ($others as $other) {
            $startsA = $exam->starts_at;
            $endsA = $exam->ends_at;
            $startsB = $other->starts_at;
            $endsB = $other->ends_at;

            $overlaps = (! $endsA || ! $startsB || $startsB->lt($endsA))
                && (! $endsB || ! $startsA || $startsA->lt($endsB));

            if ($overlaps) {
                return "Perhatian: jadwal {$exam->code} beririsan dengan ujian {$other->code} di kelas yang sama. Atur jam mulai/selesai agar siswa tidak melihat 2 ujian sekaligus.";
            }
        }

        return null;
    }
}
