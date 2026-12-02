<?php

namespace App\Livewire\Teacher;

use App\Models\ClassMember;
use App\Models\SchoolClass;
use App\Models\TeacherSeat;
use App\Models\User;
use App\Services\TeacherAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class StudentDirectoryManager extends Component
{
    use WithPagination;

    // Form pendaftaran siswa baru
    public string $studentName = '';

    public string $identityNumber = '';

    public string $pin = '';

    public string $email = '';

    public string $className = '';

    public string $seatNumber = '';

    // Form edit siswa (modal)
    public ?int $editingStudentId = null;

    public string $editStudentName = '';

    public string $editIdentityNumber = '';

    public string $editPin = '';

    public string $editEmail = '';

    public string $editClassName = '';

    public string $editSeatNumber = '';

    // Form buat kelas baru
    public string $newClassName = '';

    public string $newClassCode = '';

    public string $academicYear = '2026/2027';

    // Form input nomor kursi / PC manual
    public string $newSeatNumber = '';

    // Filter daftar siswa
    public string $search = '';

    public string $filterClassId = '';

    public int $perPage = 10;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function registerStudent(TeacherAuditService $auditService): void
    {
        $teacher = auth()->user();

        $this->studentName = trim($this->studentName);
        $this->identityNumber = trim($this->identityNumber);
        $this->email = trim($this->email);
        $this->className = trim($this->className);
        $this->seatNumber = trim($this->seatNumber);

        $validated = $this->validate([
            'studentName' => ['required', 'string', 'min:2', 'max:120'],
            'identityNumber' => ['required', 'string', 'max:50', 'unique:users,identity_number'],
            'pin' => ['required', 'string', 'min:4', 'max:50'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'className' => ['nullable', 'string', 'max:120'],
            'seatNumber' => [
                'nullable',
                'string',
                'max:20',
                Rule::exists('teacher_seats', 'seat_number')->where('teacher_id', $teacher->id),
            ],
        ], [
            'studentName.required' => 'Nama lengkap siswa wajib diisi.',
            'identityNumber.required' => 'NIS / nomor identitas siswa wajib diisi.',
            'identityNumber.unique' => 'NIS tersebut sudah terdaftar di sistem.',
            'pin.required' => 'PIN / password masuk wajib diisi.',
            'pin.min' => 'PIN / password minimal 4 karakter.',
            'email.unique' => 'Email tersebut sudah digunakan akun lain.',
            'seatNumber.exists' => 'Pilih nomor kursi dari dropdown atau tambahkan di panel No. Kursi / PC.',
        ]);

        if ($validated['seatNumber'] !== '' && $validated['className'] === '') {
            $this->addError('className', 'Isi Nama Kelas terlebih dahulu agar No. Kursi / PC siswa dapat disimpan.');

            return;
        }

        [$student, $resolvedClass] = DB::transaction(function () use ($validated, $teacher): array {
            $email = $validated['email'] !== ''
                ? $validated['email']
                : $this->generateUniqueStudentEmail($validated['identityNumber']);

            $created = User::query()->create([
                'name' => $validated['studentName'],
                'identity_number' => $validated['identityNumber'],
                'email' => $email,
                'role' => User::ROLE_STUDENT,
                'created_by_teacher_id' => $teacher->id,
                'password' => Hash::make($validated['pin']),
                'student_pin_encrypted' => $validated['pin'],
                'email_verified_at' => now(),
                'is_demo' => false,
            ]);

            $resolvedClass = $this->syncStudentClassAndSeat(
                $created,
                $teacher,
                $validated['className'],
                $validated['seatNumber'],
                replaceTeacherClasses: false
            );

            return [$created, $resolvedClass];
        });

        $auditService->log($teacher, 'register_student');

        $this->reset(['studentName', 'identityNumber', 'pin', 'email', 'className', 'seatNumber']);
        $this->resetPage();
        $this->errorMessage = null;
        $classInfo = $resolvedClass ? " ke kelas {$resolvedClass->name}" : '';
        $this->statusMessage = "Siswa {$student->name} (NIS {$student->identity_number}) berhasil didaftarkan{$classInfo}.";
    }

    public function editStudent(int $studentId): void
    {
        $teacher = auth()->user();
        $student = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->with(['classes' => fn ($q) => $q->where('teacher_id', $teacher->id)])
            ->find($studentId);

        if (! $student || ! $teacher || ! $student->canTeacherManagePin($teacher)) {
            $this->errorMessage = 'Anda tidak memiliki akses untuk mengubah data siswa ini.';

            return;
        }

        $firstClass = $student->classes->first();

        $this->editingStudentId = $student->id;
        $this->editStudentName = $student->name;
        $this->editIdentityNumber = (string) $student->identity_number;
        $this->editPin = $student->getReadableStudentPin() ?? '';
        $this->editEmail = $student->email;
        $this->editClassName = $firstClass?->name ?? '';
        $this->editSeatNumber = (string) ($firstClass?->pivot?->seat_number ?? '');
        $this->resetValidation(['editStudentName', 'editIdentityNumber', 'editPin', 'editEmail', 'editClassName', 'editSeatNumber']);
        $this->errorMessage = null;
    }

    public function cancelEditStudent(): void
    {
        $this->reset([
            'editingStudentId',
            'editStudentName',
            'editIdentityNumber',
            'editPin',
            'editEmail',
            'editClassName',
            'editSeatNumber',
        ]);
        $this->resetValidation(['editStudentName', 'editIdentityNumber', 'editPin', 'editEmail', 'editClassName', 'editSeatNumber']);
    }

    public function updateStudent(TeacherAuditService $auditService): void
    {
        if (! $this->editingStudentId) {
            return;
        }

        $teacher = auth()->user();
        $student = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->with(['classes' => fn ($q) => $q->where('teacher_id', $teacher->id)])
            ->find($this->editingStudentId);

        if (! $student || ! $teacher || ! $student->canTeacherManagePin($teacher)) {
            $this->errorMessage = 'Anda tidak memiliki akses untuk mengubah data siswa ini.';
            $this->cancelEditStudent();

            return;
        }

        $this->editStudentName = trim($this->editStudentName);
        $this->editIdentityNumber = trim($this->editIdentityNumber);
        $this->editPin = trim($this->editPin);
        $this->editEmail = trim($this->editEmail);
        $this->editClassName = trim($this->editClassName);
        $this->editSeatNumber = trim($this->editSeatNumber);

        $currentSeat = (string) ($student->classes->first()?->pivot?->seat_number ?? '');
        $seatRules = ['nullable', 'string', 'max:20'];
        if ($this->editSeatNumber !== '' && $this->editSeatNumber !== $currentSeat) {
            $seatRules[] = Rule::exists('teacher_seats', 'seat_number')->where('teacher_id', $teacher->id);
        }

        $validated = $this->validate([
            'editStudentName' => ['required', 'string', 'min:2', 'max:120'],
            'editIdentityNumber' => ['required', 'string', 'max:50', Rule::unique('users', 'identity_number')->ignore($student->id)],
            'editPin' => ['nullable', 'string', 'min:4', 'max:50'],
            'editEmail' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($student->id)],
            'editClassName' => ['nullable', 'string', 'max:120'],
            'editSeatNumber' => $seatRules,
        ], [
            'editStudentName.required' => 'Nama lengkap siswa wajib diisi.',
            'editIdentityNumber.required' => 'NIS / nomor identitas siswa wajib diisi.',
            'editIdentityNumber.unique' => 'NIS tersebut sudah dipakai siswa lain.',
            'editPin.min' => 'PIN / password minimal 4 karakter.',
            'editEmail.unique' => 'Email tersebut sudah digunakan akun lain.',
            'editSeatNumber.exists' => 'Pilih nomor kursi dari dropdown atau tambahkan di panel No. Kursi / PC.',
        ]);

        if ($validated['editSeatNumber'] !== '' && $validated['editClassName'] === '') {
            $this->addError('editClassName', 'Isi Nama Kelas terlebih dahulu agar No. Kursi / PC siswa dapat disimpan.');

            return;
        }

        DB::transaction(function () use ($student, $teacher, $validated): void {
            $email = $validated['editEmail'] !== ''
                ? $validated['editEmail']
                : $this->generateUniqueStudentEmail($validated['editIdentityNumber']);

            $attributes = [
                'name' => $validated['editStudentName'],
                'identity_number' => $validated['editIdentityNumber'],
                'email' => $email,
            ];

            if ($validated['editPin'] !== '') {
                $currentPin = $student->getReadableStudentPin();
                if ($validated['editPin'] !== $currentPin) {
                    $attributes['password'] = Hash::make($validated['editPin']);
                }
                $attributes['student_pin_encrypted'] = $validated['editPin'];
            }

            $student->update($attributes);

            $this->syncStudentClassAndSeat(
                $student,
                $teacher,
                $validated['editClassName'],
                $validated['editSeatNumber'],
                replaceTeacherClasses: true
            );
        });

        $auditService->log($teacher, 'update_student');

        $updatedName = $validated['editStudentName'];
        $this->cancelEditStudent();
        $this->errorMessage = null;
        $this->statusMessage = "Data siswa {$updatedName} berhasil diperbarui.";
    }

    public function createClass(TeacherAuditService $auditService): void
    {
        $teacher = auth()->user();

        $this->newClassName = trim($this->newClassName);
        $rawCode = trim((string) preg_replace('/^kode\s*:\s*/i', '', trim($this->newClassCode)));
        $this->newClassCode = $rawCode !== ''
            ? Str::upper(Str::slug($rawCode) ?: preg_replace('/\s+/', '-', $rawCode))
            : '';

        $validated = $this->validate([
            'newClassName' => ['required', 'string', 'max:120'],
            'newClassCode' => ['nullable', 'string', 'max:40', 'alpha_dash', 'unique:classes,code'],
            'academicYear' => ['required', 'string', 'max:20'],
        ], [
            'newClassName.required' => 'Nama kelas wajib diisi.',
            'newClassCode.unique' => 'Kode kelas sudah digunakan.',
            'newClassCode.alpha_dash' => 'Kode kelas hanya boleh huruf, angka, tanda hubung, atau garis bawah.',
        ]);

        $duplicateName = SchoolClass::query()
            ->where('teacher_id', $teacher->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($validated['newClassName'])])
            ->exists();

        if ($duplicateName) {
            $this->addError('newClassName', "Kelas {$validated['newClassName']} sudah terdaftar.");

            return;
        }

        $resolvedCode = ! empty($validated['newClassCode'])
            ? $validated['newClassCode']
            : SchoolClass::generateUniqueCode($validated['newClassName']);

        $created = SchoolClass::query()->create([
            'name' => $validated['newClassName'],
            'code' => $resolvedCode,
            'academic_year' => $validated['academicYear'],
            'teacher_id' => $teacher->id,
            'is_demo' => false,
        ]);

        $auditService->log($teacher, 'create_class');

        $this->reset(['newClassName', 'newClassCode']);
        $this->errorMessage = null;
        $this->statusMessage = "Kelas {$created->name} ({$created->code}) berhasil dibuat.";
    }

    public function createSeat(TeacherAuditService $auditService): void
    {
        $teacher = auth()->user();

        $this->newSeatNumber = TeacherSeat::normalizeSeatNumber($this->newSeatNumber);

        $validated = $this->validate([
            'newSeatNumber' => [
                'required',
                'string',
                'max:20',
                Rule::unique('teacher_seats', 'seat_number')->where('teacher_id', $teacher->id),
            ],
        ], [
            'newSeatNumber.required' => 'Nomor kursi / PC wajib diisi.',
            'newSeatNumber.max' => 'Nomor kursi maksimal 20 karakter.',
            'newSeatNumber.unique' => 'Nomor kursi tersebut sudah terdaftar.',
        ]);

        $created = TeacherSeat::query()->create([
            'teacher_id' => $teacher->id,
            'seat_number' => $validated['newSeatNumber'],
        ]);

        $auditService->log($teacher, 'create_seat');

        $this->seatNumber = $created->seat_number;
        $this->newSeatNumber = '';
        $this->errorMessage = null;
        $this->statusMessage = "Nomor kursi {$created->seat_number} berhasil ditambahkan dan siap dipilih.";
    }

    public function deleteSeat(int $seatId, TeacherAuditService $auditService): void
    {
        $teacher = auth()->user();

        $seat = TeacherSeat::query()
            ->where('teacher_id', $teacher->id)
            ->find($seatId);

        if (! $seat) {
            return;
        }

        $inUse = ClassMember::query()
            ->whereHas('schoolClass', fn ($q) => $q->where('teacher_id', $teacher->id))
            ->where('seat_number', $seat->seat_number)
            ->exists();

        if ($inUse) {
            $this->errorMessage = "Kursi {$seat->seat_number} sedang dipakai oleh siswa di kelas.";

            return;
        }

        $seatNumber = $seat->seat_number;
        $seat->delete();

        if ($this->seatNumber === $seatNumber) {
            $this->seatNumber = '';
        }

        $auditService->log($teacher, 'delete_seat');
        $this->errorMessage = null;
        $this->statusMessage = "Nomor kursi {$seatNumber} dihapus dari daftar.";
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterClassId(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function paginationView(): string
    {
        return 'livewire.teacher.pagination';
    }

    public function toggleClassFilter(?int $classId): void
    {
        $target = $classId ? (string) $classId : '';
        $this->filterClassId = $this->filterClassId === $target ? '' : $target;
        $this->resetPage();
    }

    public function deleteStudent(int $studentId, TeacherAuditService $auditService): void
    {
        $student = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->find($studentId);

        if (! $student) {
            return;
        }

        if ($student->is_demo) {
            $this->errorMessage = 'Akun siswa DEMO bawaan tidak dapat dihapus.';

            return;
        }

        if ($student->examAttempts()->exists()) {
            $this->errorMessage = "Siswa {$student->name} sudah memiliki riwayat pengerjaan ujian sehingga akun tidak dapat dihapus.";

            return;
        }

        $name = $student->name;
        DB::transaction(function () use ($student): void {
            ClassMember::query()->where('user_id', $student->id)->delete();
            $student->delete();
        });

        $auditService->log(auth()->user(), 'delete_student');
        $this->errorMessage = null;
        $this->statusMessage = "Akun siswa {$name} berhasil dihapus.";
    }

    public function render(): View
    {
        $teacher = auth()->user();

        $classes = SchoolClass::query()
            ->where('teacher_id', $teacher->id)
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $seats = TeacherSeat::query()
            ->where('teacher_id', $teacher->id)
            ->get()
            ->sortBy('seat_number', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $seatUsage = ClassMember::query()
            ->whereHas('schoolClass', fn ($q) => $q->where('teacher_id', $teacher->id))
            ->whereNotNull('seat_number')
            ->where('seat_number', '!=', '')
            ->get()
            ->groupBy('seat_number')
            ->map->count();

        $searchTerm = trim($this->search);
        $filterClassId = $this->filterClassId !== '' ? (int) $this->filterClassId : null;
        $perPage = in_array((int) $this->perPage, [10, 25, 50], true) ? (int) $this->perPage : 10;

        $students = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->with(['classes' => fn ($q) => $q->where('teacher_id', $teacher->id)])
            ->withCount('examAttempts')
            ->when($searchTerm !== '', function ($query) use ($searchTerm): void {
                $like = "%{$searchTerm}%";
                $query->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('identity_number', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($filterClassId, function ($query) use ($filterClassId): void {
                $query->whereHas('classes', fn ($sub) => $sub->where('classes.id', $filterClassId));
            })
            ->orderBy('is_demo')
            ->orderByRaw('CASE WHEN is_demo = 0 THEN id ELSE 0 END DESC')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage);

        return view('livewire.teacher.student-directory-manager', [
            'classes' => $classes,
            'seats' => $seats,
            'seatUsage' => $seatUsage,
            'students' => $students,
            'filterClassId' => $filterClassId,
        ]);
    }

    private function syncStudentClassAndSeat(
        User $student,
        User $teacher,
        string $className,
        string $seatNumber,
        bool $replaceTeacherClasses
    ): ?SchoolClass {
        $teacherClassIds = SchoolClass::query()
            ->where('teacher_id', $teacher->id)
            ->pluck('id');

        if ($className === '') {
            if ($replaceTeacherClasses && $teacherClassIds->isNotEmpty()) {
                ClassMember::query()
                    ->where('user_id', $student->id)
                    ->whereIn('class_id', $teacherClassIds)
                    ->delete();
            }

            return null;
        }

        $resolvedClass = SchoolClass::resolveOrCreateForTeacher($teacher, $className);

        if ($replaceTeacherClasses && $teacherClassIds->isNotEmpty()) {
            ClassMember::query()
                ->where('user_id', $student->id)
                ->whereIn('class_id', $teacherClassIds)
                ->where('class_id', '!=', $resolvedClass->id)
                ->delete();
        }

        ClassMember::query()->updateOrCreate(
            [
                'class_id' => $resolvedClass->id,
                'user_id' => $student->id,
            ],
            [
                'seat_number' => $seatNumber !== '' ? $seatNumber : null,
            ]
        );

        return $resolvedClass;
    }

    private function generateUniqueStudentEmail(string $identityNumber): string
    {
        $slug = Str::slug($identityNumber) ?: 'siswa';
        $candidate = "{$slug}@student.examvision.local";

        if (! User::query()->where('email', $candidate)->exists()) {
            return $candidate;
        }

        return "{$slug}-".Str::lower(Str::random(5)).'@student.examvision.local';
    }
}
