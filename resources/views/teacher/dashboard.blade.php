<x-layouts::teacher title="Dashboard Guru">
    @php
        $aiInferenceEnabled = (bool) config('examvision.ai_service.enabled');
    @endphp

    <div class="space-y-6">
        <!-- Ringkasan Status Integrasi Sistem -->
        <div class="ev-card px-5 py-3.5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span class="text-xs font-semibold text-slate-800">Status Integrasi Sistem</span>
                    <x-demo-badge label="TAHAP 1 · MVP DEMO" />
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        MySQL Aktif
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-1.5 w-1.5 rounded-full {{ config('examvision.livekit.enabled') ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ config('examvision.livekit.enabled') ? 'LiveKit SFU Aktif' : 'LiveKit Kamera Placeholder' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-1.5 w-1.5 rounded-full {{ $aiInferenceEnabled ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        {{ $aiInferenceEnabled ? 'AI Inference Diaktifkan' : 'AI Inference Nonaktif' }}
                    </span>
                </div>
            </div>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                Data ujian, progres pengerjaan, nomor soal aktif, dan status koneksi tersimpan nyata di MySQL.
                @if (config('examvision.livekit.enabled'))
                    Streaming video kamera &amp; screen share LiveKit aktif.
                @else
                    Video kamera dan screen share LiveKit menggunakan placeholder DEMO.
                @endif
                @if ($aiInferenceEnabled)
                    Layanan inferensi ekspresi wajah diaktifkan; hasil prediksi ditampilkan sebagai informasi pendukung di monitoring.
                @else
                    Layanan inferensi AI nonaktif.
                @endif
            </p>
        </div>

        <!-- Metrik Ringkasan -->
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
            <div class="ev-card p-5">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500">Ujian Aktif</p>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $metrics['active_exams'] }}</p>
            </div>

            <div class="ev-card p-5">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500">Siswa Terdaftar</p>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $metrics['registered_students'] }}</p>
            </div>

            <div class="ev-card p-5">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500">Online</p>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-emerald-700 tabular-nums">{{ $metrics['online'] }}</p>
            </div>

            <div class="ev-card p-5">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500">Sedang Ujian</p>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $metrics['in_progress'] }}</p>
            </div>

            <div class="ev-card p-5">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500">Terputus / Perlu Cek</p>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-50 text-rose-700">
                        <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-rose-700 tabular-nums">{{ $metrics['disconnected'] }}</p>
            </div>
        </div>

        <!-- Daftar Ujian Guru -->
        <div class="ev-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Ujian Anda</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Kelola ujian, soal pilihan ganda, dan buka ruang monitoring peserta.</p>
                </div>
                <a href="{{ route('teacher.exams.index') }}" class="ev-btn-primary">
                    + Buat / Kelola Ujian
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Kode &amp; Judul Ujian</th>
                            <th class="px-4 py-3">Durasi</th>
                            <th class="px-4 py-3">Soal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($exams as $exam)
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="ev-code-chip">{{ $exam->code }}</span>
                                        @if ($exam->is_demo)
                                            <x-demo-badge />
                                        @endif
                                    </div>
                                    <p class="mt-1.5 font-semibold text-slate-900">{{ $exam->title }}</p>
                                    @if ($exam->starts_at || $exam->ends_at)
                                        <p class="mt-0.5 text-[11px] text-slate-500">
                                            {{ $exam->starts_at?->format('d/m H:i') ?? 'Sekarang' }} - {{ $exam->ends_at?->format('d/m H:i') ?? 'Selesai' }} WIB
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-xs font-medium text-slate-600">{{ $exam->duration_minutes }} mnt</td>
                                <td class="px-4 py-4 text-xs font-medium text-slate-600">{{ $exam->questions_count }} soal</td>
                                <td class="px-4 py-4">
                                    @php
                                        $scheduleLabel = $exam->scheduleStatusLabel();
                                        $badgeVariant = match ($scheduleLabel) {
                                            'Aktif' => 'online',
                                            'Terjadwal' => 'warning',
                                            'Jadwal Berakhir' => 'offline',
                                            default => 'neutral',
                                        };
                                    @endphp
                                    <x-status-pill :variant="$badgeVariant" :label="$scheduleLabel" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('teacher.exams.questions', $exam) }}" class="ev-btn-secondary py-1.5">
                                            Soal
                                        </a>
                                        <a href="{{ route('teacher.exams.participants', $exam) }}" class="ev-btn-secondary py-1.5">
                                            Peserta
                                        </a>
                                        <a href="{{ route('teacher.monitoring', ['exam' => $exam->id]) }}" class="ev-btn-primary py-1.5">
                                            Monitoring
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">
                                    Belum ada ujian. Klik &ldquo;+ Buat / Kelola Ujian&rdquo; untuk membuat ujian pertama Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::teacher>
