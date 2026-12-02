<div class="space-y-5">
    <!-- Pemilih Ujian -->
    <div class="ev-card flex flex-wrap items-center justify-between gap-4 p-5">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base font-bold text-slate-900">
                    {{ $exam ? $exam->title : 'Belum Ada Ujian' }}
                </h2>
                @if ($exam?->is_demo)
                    <x-demo-badge />
                @endif
            </div>
            @if ($exam)
                <p class="mt-1 text-xs text-slate-500">
                    Kode: <strong class="text-slate-700">{{ $exam->code }}</strong> · {{ $students->count() }} peserta terdaftar · {{ $exam->questions_count }} soal
                    @if (! $exam->isPublished())
                        · <span class="font-semibold text-amber-700">Status masih Draft (publikasikan agar siswa bisa login)</span>
                    @endif
                </p>
            @endif
        </div>

        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            @if ($exams->isNotEmpty())
                <select wire:model.live="examId"
                        aria-label="Pilih Ujian"
                        class="ev-input-sm w-full min-w-0 font-semibold text-slate-700 sm:w-auto sm:max-w-md">
                    @foreach ($exams as $item)
                        <option value="{{ $item->id }}">
                            {{ $item->code }} — {{ \Illuminate\Support\Str::limit($item->title, 40) }}
                        </option>
                    @endforeach
                </select>
            @endif

            @if ($exam)
                <a href="{{ route('teacher.monitoring', ['exam' => $exam->id]) }}" class="ev-btn-primary w-full sm:w-auto">
                    Buka Grid Monitoring
                </a>
            @endif
        </div>
    </div>

    @if ($statusMessage)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($exam)
        <!-- Panel Penugasan Peserta & Kelas (Tanpa Form Input Siswa Baru) -->
        <section class="ev-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tugaskan Siswa atau Kelas ke Ujian</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Pilih siswa atau satu kelas yang sudah terdaftar untuk mengikuti ujian <strong class="text-slate-700">{{ $exam->code }}</strong>.
                    </p>
                </div>

                <a href="{{ route('teacher.students.index') }}" class="ev-btn-secondary">
                    + Kelola / Input Siswa &amp; Kelas
                </a>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-4">
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pilih Siswa Terdaftar</h4>
                    <form wire:submit="assignExistingStudent" class="mt-2.5 flex items-center gap-2">
                        <select wire:model="existingStudentId"
                                @disabled($availableStudents->isEmpty())
                                class="ev-input-sm min-w-0 flex-1 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500">
                            <option value="">
                                {{ $availableStudents->isEmpty() ? '-- Semua siswa sudah terdaftar di ujian ini --' : '-- Pilih Siswa Terdaftar --' }}
                            </option>
                            @foreach ($availableStudents as $avail)
                                <option value="{{ $avail->id }}">
                                    {{ $avail->identity_number }} — {{ $avail->name }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit"
                                @disabled($availableStudents->isEmpty())
                                class="ev-btn-secondary shrink-0 py-1.5 disabled:cursor-not-allowed disabled:opacity-50">
                            Tambah
                        </button>
                    </form>
                    @if ($availableStudents->isEmpty())
                        <p class="mt-1.5 text-[11px] text-slate-500">
                            Seluruh akun siswa yang tersedia sudah masuk ke ujian {{ $exam->code }}. Jika Anda membuat ujian baru atau mendaftarkan siswa di kelas lain lewat <strong>Siswa &amp; Kelas</strong>, pilihannya akan muncul di sini.
                        </p>
                    @endif
                    @error('existingStudentId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-4">
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Tugaskan Satu Kelas</h4>
                    <form wire:submit="assignClass" class="mt-2.5 flex items-center gap-2">
                        <select wire:model="assignClassId" class="ev-input-sm min-w-0 flex-1">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}">
                                    {{ $class->name }} ({{ $class->students_count }} siswa)
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="ev-btn-primary shrink-0 py-1.5">
                            Tugaskan Kelas
                        </button>
                    </form>
                    @error('assignClassId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror

                    @if ($assignedClasses->isNotEmpty())
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            @foreach ($assignedClasses as $assignedClass)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50/80 px-2.5 py-0.5 text-[11px] font-medium text-blue-800">
                                    {{ $assignedClass->name }}
                                    <button type="button"
                                            wire:click="removeClassAssignment({{ $assignedClass->id }})"
                                            wire:confirm="Cabut penugasan kelas {{ $assignedClass->name }} dari ujian ini?"
                                            class="font-bold text-rose-600 hover:text-rose-800"
                                            title="Lepas kelas">&times;</button>
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- Tabel Peserta -->
        <div class="ev-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">No. Kursi / NIS</th>
                            <th class="px-4 py-3">Nama Peserta</th>
                            <th class="px-4 py-3">Status Ujian</th>
                            <th class="px-4 py-3">Koneksi</th>
                            <th class="px-4 py-3">Kamera</th>
                            <th class="px-4 py-3">Soal / Progres</th>
                            <th class="px-4 py-3">Sisa Waktu</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($students as $student)
                            @php
                                $attempt = $attempts->get($student->id);
                                $seat = $student->classes->first()?->pivot?->seat_number;
                                $conn = $attempt ? $attempt->effectiveConnectionStatus() : 'offline';
                                $totalQ = $exam->questions_count ?? 0;
                                $answered = $attempt?->answered_count ?? 0;
                                $isDirect = in_array($student->id, $directUserIds, true);
                                $cameraLabel = match ($attempt?->camera_status) {
                                    \App\Models\ExamAttempt::CAMERA_READY => 'Aktif',
                                    \App\Models\ExamAttempt::CAMERA_DENIED, \App\Models\ExamAttempt::CAMERA_ERROR => 'Ditolak/Bermasalah',
                                    \App\Models\ExamAttempt::CAMERA_DEMO_PLACEHOLDER => 'Placeholder DEMO',
                                    default => 'Belum Aktif',
                                };
                            @endphp
                            <tr wire:key="participant-row-{{ $student->id }}" class="transition hover:bg-slate-50/80">
                                <td class="px-5 py-3.5">
                                    <span class="ev-code-chip">{{ $seat ?? '-' }}</span>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $student->identity_number }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-slate-900">{{ $student->name }}</span>
                                        @if ($student->is_demo)
                                            <x-demo-badge />
                                        @endif
                                    </div>
                                    @if ($student->classes->isNotEmpty())
                                        <p class="mt-0.5 text-[11px] text-slate-500">
                                            Kelas: {{ $student->classes->pluck('name')->join(', ') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if (! $attempt)
                                        <x-status-pill variant="neutral" label="Belum Mulai" />
                                    @elseif ($attempt->isInProgress())
                                        <x-status-pill variant="online" label="Sedang Ujian" />
                                    @else
                                        <x-status-pill variant="warning" label="Selesai" />
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($conn === 'online')
                                        <x-status-pill variant="online" label="Online" />
                                    @elseif ($conn === 'reconnecting')
                                        <x-status-pill variant="warning" label="Menyambung" />
                                    @else
                                        <x-status-pill variant="offline" label="Terputus" />
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600">
                                    {{ $cameraLabel }}
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700">
                                    <span class="font-semibold text-slate-800">{{ $attempt ? 'Soal #' . $attempt->current_question_number : '-' }}</span>
                                    <span class="text-slate-400">·</span>
                                    <span>{{ $answered }}/{{ $totalQ }}</span>
                                </td>
                                <td class="px-4 py-3.5 font-mono text-xs font-semibold text-slate-800">
                                    {{ $attempt ? $attempt->formattedRemainingTime() : sprintf('%02d:00', $exam->duration_minutes) }}
                                </td>
                                <td class="px-5 py-3.5 text-right text-xs">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($attempt)
                                            <button type="button"
                                                    wire:click="resetAttempt({{ $student->id }})"
                                                    wire:confirm="Reset sesi ujian {{ $student->name }}? Jawaban sebelumnya pada ujian ini akan dihapus agar siswa bisa mulai ulang."
                                                    class="ev-btn-warning py-1">
                                                Reset Sesi
                                            </button>
                                        @endif

                                        @if ($isDirect)
                                            <button type="button"
                                                    wire:click="removeDirectStudent({{ $student->id }})"
                                                    wire:confirm="Keluarkan {{ $student->name }} dari ujian ini?"
                                                    class="ev-btn-danger py-1">
                                                Lepas
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-500">
                                    Belum ada peserta yang ditugaskan pada ujian ini. Pilih siswa atau kelas di atas, atau daftarkan siswa baru di menu <a href="{{ route('teacher.students.index') }}" class="font-semibold text-blue-700 underline">Siswa &amp; Kelas</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="ev-card p-10 text-center text-sm text-slate-500">
            Buat ujian terlebih dahulu di menu <strong class="text-slate-700">Ujian</strong> untuk mendaftarkan peserta.
        </div>
    @endif
</div>
