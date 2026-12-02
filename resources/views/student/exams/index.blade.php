<x-layouts::student title="Daftar Ujian Saya">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">Ujian Aktif Saat Ini</h1>
                    @if ($exams->contains('is_demo', true))
                        <x-demo-badge label="DATA DEMO" />
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    Hanya ujian yang sedang berada dalam jadwal buka yang ditampilkan untuk memulai sesi.
                </p>
            </div>
        </div>

        @if ($exams->isEmpty())
            <div class="ev-card p-6 text-center sm:p-10">
                <p class="text-base font-semibold text-slate-800">Belum ada ujian yang sedang dibuka saat ini</p>
                <p class="mt-1 text-sm text-slate-500">
                    @if (($upcomingCount ?? 0) > 0)
                        Ada {{ $upcomingCount }} ujian terjadwal yang akan muncul otomatis ketika jam mulai tiba.
                    @else
                        Hubungi guru pengawas apabila ujian kelas Anda belum muncul.
                    @endif
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($exams as $exam)
                    @php
                        $attempt = $attemptsByExam->get($exam->id);
                        $isHighlighted = $highlightedExamCode && $highlightedExamCode === $exam->code;
                    @endphp
                    <div class="ev-card flex flex-col justify-between p-4 sm:p-6 {{ $isHighlighted ? 'border-blue-600 ring-2 ring-blue-600/15' : '' }}">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="ev-code-chip">{{ $exam->code }}</span>
                                <div class="flex items-center gap-2">
                                    @if ($exam->is_demo)
                                        <x-demo-badge />
                                    @endif
                                    @if (! $attempt)
                                        <x-status-pill variant="neutral" label="Belum Dimulai" />
                                    @else
                                        <x-status-pill variant="online" label="Sedang Berlangsung" />
                                    @endif
                                </div>
                            </div>

                            <h2 class="mt-4 text-lg font-bold text-slate-900">{{ $exam->title }}</h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Pengampu: {{ $exam->teacher?->name ?? 'Guru Pengawas' }}
                            </p>

                            @if ($exam->starts_at || $exam->ends_at)
                                <p class="mt-2 text-xs text-slate-600">
                                    Jadwal:
                                    <strong class="text-slate-800">{{ $exam->starts_at?->format('d/m/Y H:i') ?? 'Sekarang' }}</strong>
                                    s.d.
                                    <strong class="text-slate-800">{{ $exam->ends_at?->format('d/m/Y H:i') ?? 'Selesai' }}</strong> WIB
                                </p>
                            @endif

                            <dl class="mt-4 grid grid-cols-1 gap-2 rounded-lg border border-slate-200/70 bg-slate-50/80 p-3 text-xs sm:grid-cols-3 sm:gap-3">
                                <div>
                                    <dt class="text-slate-500">Durasi</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $exam->duration_minutes }} Menit</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Jumlah Soal</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $exam->questions_count }} Soal</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Progres</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">
                                        {{ $attempt?->answered_count ?? 0 }} / {{ $exam->questions_count }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="mt-6 flex justify-end">
                            @if ($attempt && $attempt->isInProgress())
                                <a href="{{ route('student.attempts.show', $attempt) }}" class="ev-btn-primary w-full py-2.5 text-sm sm:w-auto">
                                    Lanjutkan Ujian
                                </a>
                            @else
                                <a href="{{ route('student.exams.lobby', $exam) }}" class="ev-btn-primary w-full py-2.5 text-sm sm:w-auto">
                                    Buka Lobby Ujian
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if (($completedExams ?? collect())->isNotEmpty())
            <div class="ev-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Ujian Selesai</h2>
                <div class="mt-3 divide-y divide-slate-100">
                    @foreach ($completedExams as $doneExam)
                        @php
                            $doneAttempt = $attemptsByExam->get($doneExam->id);
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
                            <div>
                                <span class="ev-code-chip">{{ $doneExam->code }}</span>
                                <span class="ml-2 font-medium text-slate-800">{{ $doneExam->title }}</span>
                            </div>
                            <a href="{{ route('student.attempts.show', $doneAttempt) }}" class="ev-btn-secondary py-1.5">
                                Lihat Ringkasan
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts::student>
