<x-layouts::teacher title="Manajemen Ujian">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <!-- Form Buat Ujian -->
        <section class="ev-card p-6 xl:col-span-4">
            <h2 class="text-base font-bold text-slate-900">Buat Ujian Baru</h2>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                Atur durasi dan jadwal jam mulai/selesai (WIB) agar ujian hanya muncul di siswa sesuai waktunya.
            </p>

            <form method="POST" action="{{ route('teacher.exams.store') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="title" class="block text-xs font-semibold text-slate-700">Judul Ujian</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" required
                           placeholder="Contoh: Ujian Tengah Semester Fisika"
                           class="ev-input mt-1">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="code" class="block text-xs font-semibold text-slate-700">Kode Ujian</label>
                        <input id="code" name="code" type="text" value="{{ old('code') }}" required
                               placeholder="FIS-XII-01"
                               class="ev-input mt-1 uppercase">
                    </div>
                    <div>
                        <label for="duration_minutes" class="block text-xs font-semibold text-slate-700">Durasi (Menit)</label>
                        <input id="duration_minutes" name="duration_minutes" type="number" min="5" max="300"
                               value="{{ old('duration_minutes', 60) }}" required
                               class="ev-input mt-1">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="starts_at" class="block text-xs font-semibold text-slate-700">Jam Mulai (WIB)</label>
                        <input id="starts_at" name="starts_at" type="datetime-local"
                               value="{{ old('starts_at') }}"
                               class="ev-input-sm mt-1 w-full py-2">
                    </div>
                    <div>
                        <label for="ends_at" class="block text-xs font-semibold text-slate-700">Jam Selesai (WIB)</label>
                        <input id="ends_at" name="ends_at" type="datetime-local"
                               value="{{ old('ends_at') }}"
                               class="ev-input-sm mt-1 w-full py-2">
                    </div>
                </div>
                <p class="-mt-2 text-[11px] text-slate-500">
                    Opsional: kosongkan jam jika ingin ujian langsung terbuka setelah dipublikasikan.
                </p>

                <div>
                    <label for="subject" class="block text-xs font-semibold text-slate-700">Mata Pelajaran</label>
                    <input id="subject" name="subject" type="text" value="{{ old('subject') }}"
                           placeholder="Fisika / Matematika / Informatika"
                           class="ev-input mt-1">
                </div>

                <div>
                    <label for="class_name" class="block text-xs font-semibold text-slate-700">Nama Kelas (Pilih atau Ketik Baru)</label>
                    <input id="class_name"
                           name="class_name"
                           type="text"
                           list="exam-classes-datalist"
                           value="{{ old('class_name') }}"
                           placeholder="Pilih atau ketik nama kelas (opsional)"
                           class="ev-input mt-1">
                    <datalist id="exam-classes-datalist">
                        @foreach ($classes as $class)
                            <option value="{{ $class->name }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label for="instructions" class="block text-xs font-semibold text-slate-700">Instruksi Ujian</label>
                    <textarea id="instructions" name="instructions" rows="3"
                              placeholder="Petunjuk pengerjaan untuk siswa..."
                              class="ev-input mt-1">{{ old('instructions') }}</textarea>
                </div>

                <div class="space-y-2 rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 text-xs text-slate-700">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="show_score_after_submit" value="1" @checked(old('show_score_after_submit')) class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                        <span>Tampilkan skor pilihan ganda ke siswa setelah dikumpulkan</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="allow_teacher_answer_key" value="1" @checked(old('allow_teacher_answer_key')) class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                        <span>Izinkan tampilan kunci jawaban di panel monitoring guru</span>
                    </label>
                </div>

                <button type="submit" class="ev-btn-primary w-full py-2.5 text-sm">
                    Simpan &amp; Tambah Soal
                </button>
            </form>
        </section>

        <!-- Daftar Ujian -->
        <section class="ev-card overflow-hidden xl:col-span-8">
            <div class="border-b border-slate-200/80 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Daftar &amp; Jadwal Ujian</h2>
                <p class="mt-0.5 text-xs text-slate-500">Gunakan &ldquo;Atur Jadwal&rdquo; untuk menetapkan tanggal, jam, dan menit agar ujian di siswa tampil bergantian sesuai jadwal.</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($exams as $exam)
                    @php
                        $scheduleLabel = $exam->scheduleStatusLabel();
                        $badgeVariant = match ($scheduleLabel) {
                            'Aktif' => 'online',
                            'Terjadwal' => 'warning',
                            'Jadwal Berakhir' => 'offline',
                            default => 'neutral',
                        };
                    @endphp
                    <div class="px-6 py-4 space-y-3 transition hover:bg-slate-50/60">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="ev-code-chip">{{ $exam->code }}</span>
                                    @if ($exam->is_demo)
                                        <x-demo-badge />
                                    @endif
                                    <x-status-pill :variant="$badgeVariant" :label="$scheduleLabel" />
                                </div>
                                <p class="mt-1.5 font-semibold text-slate-900">{{ $exam->title }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $exam->duration_minutes }} menit · {{ $exam->questions_count }} soal
                                    @if ($exam->assignments->isNotEmpty())
                                        · Kelas: <span class="font-medium text-slate-700">{{ $exam->assignments->pluck('schoolClass.name')->filter()->join(', ') }}</span>
                                    @endif
                                </p>
                                <p class="mt-1 text-[11px] text-slate-600">
                                    Jadwal:
                                    @if ($exam->starts_at || $exam->ends_at)
                                        <strong class="text-slate-800">{{ $exam->starts_at?->format('d/m/Y H:i') ?? 'Sekarang' }}</strong>
                                        s.d.
                                        <strong class="text-slate-800">{{ $exam->ends_at?->format('d/m/Y H:i') ?? 'Tidak dibatasi' }}</strong> WIB
                                    @else
                                        <span>Terbuka langsung selama berstatus Aktif</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button"
                                        onclick="document.getElementById('schedule-form-{{ $exam->id }}')?.classList.toggle('hidden')"
                                        class="ev-btn-secondary py-1.5">
                                    Atur Jadwal
                                </button>

                                <a href="{{ route('teacher.exams.questions', $exam) }}" class="ev-btn-secondary py-1.5">
                                    Kelola Soal ({{ $exam->questions_count }})
                                </a>

                                @if (! $exam->isPublished())
                                    <form method="POST" action="{{ route('teacher.exams.publish', $exam) }}">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700">
                                            Publikasikan
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('teacher.exams.draft', $exam) }}">
                                        @csrf
                                        <button type="submit" class="ev-btn-warning">
                                            Jadikan Draft
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('teacher.monitoring', ['exam' => $exam->id]) }}" class="ev-btn-primary py-1.5">
                                    Monitoring
                                </a>
                            </div>
                        </div>

                        <!-- Form Edit Jadwal Inline -->
                        <form id="schedule-form-{{ $exam->id }}"
                              method="POST"
                              action="{{ route('teacher.exams.schedule', $exam) }}"
                              class="hidden rounded-lg border border-slate-200 bg-slate-50/90 p-3.5">
                            @csrf
                            @method('PATCH')
                            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-4">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">Durasi (Menit)</label>
                                    <input name="duration_minutes" type="number" min="5" max="300"
                                           value="{{ $exam->duration_minutes }}" required
                                           class="ev-input-sm mt-1 w-full">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">Jam Mulai (WIB)</label>
                                    <input name="starts_at" type="datetime-local"
                                           value="{{ $exam->starts_at?->format('Y-m-d\TH:i') }}"
                                           class="ev-input-sm mt-1 w-full">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">Jam Selesai (WIB)</label>
                                    <input name="ends_at" type="datetime-local"
                                           value="{{ $exam->ends_at?->format('Y-m-d\TH:i') }}"
                                           class="ev-input-sm mt-1 w-full">
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="ev-btn-primary w-full py-1.5">
                                        Simpan Jadwal
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-sm text-slate-500">
                        Belum ada ujian terdaftar.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts::teacher>
