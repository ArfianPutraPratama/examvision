<x-layouts::student :title="'Lobby — ' . $exam->title">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('student.exams.index') }}" class="text-sm font-semibold text-slate-600 transition hover:text-blue-700">
                &larr; Kembali ke Daftar Ujian
            </a>
            @if ($exam->is_demo)
                <x-demo-badge label="MODE DEMO TAHAP 1" />
            @endif
        </div>

        <div class="ev-card p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200/80 pb-5">
                <div>
                    <span class="ev-code-chip">{{ $exam->code }}</span>
                    <h1 class="mt-3 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $exam->title }}</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $exam->subject ?? 'Mata Pelajaran' }} · Pengawas: <span class="font-medium text-slate-700">{{ $exam->teacher?->name }}</span>
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4 rounded-xl border border-slate-200/80 bg-slate-50/80 px-4 py-3 text-sm">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500">Durasi</p>
                        <p class="font-bold text-slate-900">{{ $exam->duration_minutes }} Menit</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500">Jumlah Soal</p>
                        <p class="font-bold text-slate-900">{{ $exam->questions_count }} Pilihan Ganda</p>
                    </div>
                </div>
            </div>

            <!-- Instruksi & Pemberitahuan Privasi -->
            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-7">
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">Instruksi Ujian</h2>
                        <div class="mt-2 whitespace-pre-line rounded-xl border border-slate-200/80 bg-slate-50/80 p-4 text-sm leading-relaxed text-slate-700">
                            {{ $exam->instructions ?: 'Kerjakan setiap soal dengan jujur. Jawaban disimpan otomatis ke server.' }}
                        </div>
                    </div>

                    <div class="rounded-xl border border-blue-200/70 bg-blue-50/50 p-4 text-xs leading-relaxed text-slate-700">
                        <p class="font-bold text-blue-950">Pemberitahuan Privasi &amp; Transparansi</p>
                        <ul class="mt-2 list-disc space-y-1 pl-4 text-slate-600">
                            <li>Kamera dan berbagi layar selalu menampilkan indikator aktif yang terlihat oleh Anda.</li>
                            <li>Tidak ada perekaman video atau layar secara default, dan tidak ada pengambilan kamera/layar secara diam-diam.</li>
                            <li>Berbagi layar hanya dimulai melalui tombol eksplisit dan persetujuan dialog browser Anda (diaktifkan saat integrasi LiveKit Tahap 3).</li>
                        </ul>
                    </div>
                </div>

                <!-- Checklist Kesiapan & Uji Kamera Lokal -->
                <div class="lg:col-span-5"
                     x-data="{
                        initLobbyMedia() {
                            window.ExamVisionMedia?.init({
                                examId: @js($exam->id),
                                livekitEnabled: false,
                                videoElId: 'lobby-camera-video',
                                placeholderElId: 'lobby-camera-placeholder',
                                statusElId: 'lobby-camera-badge',
                                hintElId: 'lobby-camera-hint',
                                cameraBtnId: 'lobby-camera-btn',
                            });
                        }
                     }"
                     x-init="initLobbyMedia()">
                    <div class="rounded-xl border border-slate-200/90 bg-slate-50/80 p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-bold text-slate-900">Checklist Kesiapan</h2>
                            @if ($exam->is_demo)
                                <x-demo-badge label="DATA DEMO" />
                            @endif
                        </div>

                        <!-- Pratinjau Uji Kamera Lokal -->
                        <div class="mt-4 overflow-hidden rounded-lg border border-slate-300/80 bg-[#0f172a]">
                            <div class="relative aspect-video w-full">
                                <video id="lobby-camera-video" class="hidden h-full w-full object-cover" autoplay playsinline muted></video>
                                <div id="lobby-camera-placeholder" class="flex h-full w-full flex-col items-center justify-center p-4 text-center text-slate-300">
                                    <span class="text-xs font-semibold text-white">Pratinjau Kamera Belum Aktif</span>
                                    <span class="mt-1 text-[11px] text-slate-400">Klik tombol di bawah untuk menguji kamera browser Anda</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <span id="lobby-camera-badge" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                                Kamera Nonaktif
                            </span>
                            <button id="lobby-camera-btn"
                                    type="button"
                                    onclick="window.ExamVisionMedia?.toggleCamera()"
                                    class="ev-btn-primary py-1.5">
                                Aktifkan Kamera
                            </button>
                        </div>

                        <p id="lobby-camera-hint" class="mt-2 text-[11px] leading-relaxed text-slate-500">
                            Kamera hanya menyala setelah Anda menyetujui izin browser.
                        </p>

                        <ul class="mt-4 space-y-2 text-xs">
                            <li class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2">
                                <span class="text-slate-700">Koneksi Backend Laravel</span>
                                <x-status-pill variant="online" label="Siap" />
                            </li>
                            <li class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2">
                                <span class="text-slate-700">Koneksi Video LiveKit</span>
                                @if (config('examvision.livekit.enabled'))
                                    <x-status-pill variant="online" label="Aktif (.env)" />
                                @else
                                    <x-status-pill variant="warning" label="Belum Aktif (.env)" />
                                @endif
                            </li>
                        </ul>

                        <form method="POST" action="{{ route('student.exams.start', $exam) }}" class="mt-5">
                            @csrf
                            <button type="submit" class="ev-btn-primary w-full py-3 text-sm">
                                {{ $attempt && $attempt->isInProgress() ? 'Lanjutkan Ujian Sekarang' : 'Mulai Ujian' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts::student>
