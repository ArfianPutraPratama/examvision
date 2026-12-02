<div class="space-y-4"
     x-data="{
        formattedTime: @js($attempt->formattedRemainingTime()),
        browserOnline: true,
        cleanupTimer: null,
        cleanupConnection: null,
        initRunner() {
            if (window.ExamVision) {
                this.cleanupTimer = window.ExamVision.createExamTimer({
                    expiresAtIso: @js($attempt->isInProgress() ? $attempt->expires_at?->toIso8601String() : null),
                    onTick: (_sec, text) => {
                        this.formattedTime = text;
                    },
                    onExpire: () => {
                        $wire.dispatch('exam-timer-expired');
                    }
                });

                this.cleanupConnection = window.ExamVision.bindConnectionListeners((state) => {
                    this.browserOnline = state === 'online';
                    $wire.dispatch('exam-connection-changed', { state });
                });
            }

            if (window.ExamVisionMedia && @js($attempt->isInProgress())) {
                window.ExamVisionMedia.init({
                    examId: @js($exam->id),
                    attemptId: @js($attempt->id),
                    heartbeatUrl: @js(route('student.attempts.heartbeat', $attempt)),
                    tokenUrl: @js(route('api.livekit.token')),
                    aiFrameUrl: @js(route('api.student.attempts.ai.frame', $attempt)),
                    aiEnabled: @js((bool) config('examvision.ai_service.enabled')),
                    aiSampleIntervalSeconds: @js((int) config('examvision.ai_service.sample_interval_seconds', 5)),
                    livekitEnabled: @js((bool) config('examvision.livekit.enabled')),
                    autoStartIfReady: @js($cameraPlaceholderStatus === \App\Models\ExamAttempt::CAMERA_READY),
                    videoElId: 'student-camera-video',
                    placeholderElId: 'student-camera-placeholder',
                    statusElId: 'student-camera-badge',
                    hintElId: 'student-camera-hint',
                    cameraBtnId: 'student-camera-btn',
                    screenBtnId: 'student-screen-btn',
                });
            }
        }
     }"
     x-init="initRunner()"
     wire:poll.20s="heartbeat">

    @if ($attempt->isFinished())
        <!-- Ringkasan Selesai Ujian -->
        <div class="ev-card mx-auto max-w-2xl p-5 sm:p-8">
            <div class="flex items-center justify-between gap-3">
                <span class="ev-code-chip">{{ $exam->code }}</span>
                @if ($exam->is_demo)
                    <x-demo-badge />
                @endif
            </div>

            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">
                {{ $attempt->status === \App\Models\ExamAttempt::STATUS_EXPIRED ? 'Waktu Ujian Berakhir' : 'Ujian Telah Dikumpulkan' }}
            </h1>
            <p class="mt-2 text-sm text-slate-600">
                Seluruh jawaban Anda untuk ujian <strong class="text-slate-900">{{ $exam->title }}</strong> telah tersimpan di server.
            </p>

            <dl class="mt-6 grid grid-cols-1 gap-4 rounded-xl border border-slate-200/80 bg-slate-50/80 p-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-xs text-slate-500">Soal Terjawab</dt>
                    <dd class="mt-1 font-bold text-slate-900">{{ $attempt->answered_count }} / {{ $totalQuestions }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Waktu Mulai</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $attempt->started_at?->format('H:i:s d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Waktu Kumpul</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $attempt->submitted_at?->format('H:i:s d/m/Y') }}</dd>
                </div>
            </dl>

            @if ($exam->show_score_after_submit && $attempt->score !== null)
                <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                    Nilai pilihan ganda sementara: <strong>{{ number_format((float) $attempt->score, 0) }} / 100</strong>
                </div>
            @endif

            <div class="mt-6 flex justify-end">
                <a href="{{ route('student.exams.index') }}" class="ev-btn-primary w-full py-2.5 text-sm sm:w-auto">
                    Kembali ke Daftar Ujian
                </a>
            </div>
        </div>
    @else
        <!-- Banner Koneksi Putus / Error -->
        <div x-show="!browserOnline" x-cloak class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <strong>Koneksi terputus.</strong> Jawaban yang sudah tersimpan tetap aman di database. Sistem akan menyambung kembali saat jaringan tersedia.
        </div>

        @if ($errorMessage)
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errorMessage }}
            </div>
        @endif

        <!-- Bar Atas Info Ujian + Timer + Kamera Kanan Atas -->
        <div class="ev-card px-4 py-4 sm:px-5 sm:py-3.5">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="ev-code-chip">{{ $exam->code }}</span>
                        <h1 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">{{ $exam->title }}</h1>
                        @if ($exam->is_demo)
                            <x-demo-badge />
                        @endif
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span>Terjawab: <strong class="text-slate-800">{{ $answeredCount }}/{{ $totalQuestions }}</strong></span>
                        <span>·</span>
                        <span wire:loading.remove wire:target="selectOption">
                            @if ($lastSavedAt)
                                Tersimpan otomatis pukul {{ $lastSavedAt }}
                            @else
                                Autosave aktif
                            @endif
                        </span>
                        <span wire:loading wire:target="selectOption" class="font-semibold text-blue-700">
                            Menyimpan jawaban...
                        </span>
                    </div>
                    <p wire:ignore id="student-camera-hint" class="mt-1.5 text-[11px] leading-relaxed text-slate-500">
                        @if (config('examvision.ai_service.enabled'))
                            Saat Anda mengaktifkan kamera, sampel gambar berkala ({{ config('examvision.ai_service.sample_interval_seconds', 5) }} detik) dikirim untuk perkiraan ekspresi dan tidak disimpan. Kamera dan berbagi layar memiliki indikator aktif; Anda dapat menghentikannya kapan saja.
                        @elseif (config('examvision.livekit.enabled'))
                            Kamera &amp; berbagi layar hanya aktif setelah izin browser dan memiliki indikator aktif.
                        @else
                            Kamera hanya aktif setelah izin browser. Berbagi layar memerlukan tindakan dan izin browser.
                        @endif
                    </p>
                </div>

                <!-- Kanan Atas: Status Koneksi, Sisa Waktu, & Kotak Kamera Siswa -->
                <div class="flex w-full flex-col gap-3 border-t border-slate-200 pt-3 md:w-auto md:flex-row md:items-center md:gap-3 md:border-t-0 md:pt-0">
                    <div class="flex items-center justify-between gap-3 md:justify-start">
                        <div x-show="browserOnline">
                            <x-status-pill variant="online" label="Online" />
                        </div>
                        <div x-show="!browserOnline" x-cloak>
                            <x-status-pill variant="offline" label="Terputus" />
                        </div>

                        <div class="rounded-lg border border-blue-200 bg-[#0f1b3d] px-3.5 py-2 text-right text-white">
                            <p class="text-[10px] font-medium uppercase tracking-wider text-blue-200">Sisa Waktu</p>
                            <p class="font-mono text-lg font-bold tabular-nums" x-text="formattedTime">{{ $attempt->formattedRemainingTime() }}</p>
                        </div>
                    </div>

                    <!-- Kotak Kamera & Kontrol Layar di Kanan Atas -->
                    <div class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-2.5 md:flex md:border-l md:border-slate-200 md:pl-3">
                        <div wire:ignore class="w-24 shrink-0 overflow-hidden rounded-lg border border-slate-300 bg-[#0f172a] sm:w-28">
                            <div class="relative aspect-4/3 w-full">
                                <video id="student-camera-video" class="hidden h-full w-full object-cover" autoplay playsinline muted></video>
                                <div id="student-camera-placeholder" class="flex h-full w-full flex-col items-center justify-center p-1.5 text-center text-slate-200">
                                    <span class="rounded bg-blue-500/20 px-1.5 py-0.5 text-[9px] font-bold text-blue-200">CAM</span>
                                    <span class="mt-0.5 text-[9px] text-slate-400">Nonaktif</span>
                                </div>
                            </div>
                        </div>

                        <div wire:ignore class="flex w-full min-w-0 flex-col gap-1 md:w-36">
                            <span id="student-camera-badge" data-compact="1" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 whitespace-nowrap">
                                @if ($cameraPlaceholderStatus === \App\Models\ExamAttempt::CAMERA_READY)
                                    Kamera Siap
                                @elseif ($cameraPlaceholderStatus === \App\Models\ExamAttempt::CAMERA_DENIED)
                                    Izin Ditolak
                                @else
                                    Kamera Nonaktif
                                @endif
                            </span>

                            <button id="student-camera-btn"
                                    data-compact="1"
                                    data-hide-when-active="1"
                                    type="button"
                                    onclick="window.ExamVisionMedia?.toggleCamera()"
                                    class="w-full rounded-lg bg-blue-700 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-blue-800">
                                Aktifkan Kamera
                            </button>

                            <button id="student-screen-btn"
                                    data-compact="1"
                                    type="button"
                                    onclick="window.ExamVisionMedia?.toggleScreenShare()"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50">
                                Bagikan Layar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($feedbackMessage)
            <div class="ev-card px-4 py-2.5 text-xs text-slate-700">
                {{ $feedbackMessage }}
            </div>
        @endif

        <!-- Grid Utama Soal + Panel Kanan -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <!-- Area Soal Utama -->
            <section class="ev-card p-6 lg:col-span-8 sm:p-7">
                @if ($currentQuestion)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="rounded-lg bg-blue-700 px-3 py-1 text-xs font-semibold text-white">
                                Soal {{ $currentQuestion->sort_order }} dari {{ $totalQuestions }}
                            </span>
                            <span class="text-xs font-medium text-slate-500">Bobot {{ $currentQuestion->points }} poin</span>
                        </div>
                        @if (isset($selectedAnswers[$currentQuestion->id]))
                            <x-status-pill variant="online" label="Sudah Dijawab" />
                        @else
                            <x-status-pill variant="neutral" label="Belum Dijawab" />
                        @endif
                    </div>

                    <div class="mt-6">
                        <p class="text-base leading-relaxed font-medium text-slate-900 sm:text-lg">
                            {{ $currentQuestion->prompt }}
                        </p>
                    </div>

                    <div class="mt-6 space-y-3">
                        @foreach ($currentQuestion->options as $option)
                            @php
                                $isSelected = ($selectedAnswers[$currentQuestion->id] ?? null) === $option->id;
                            @endphp
                            <button type="button"
                                    wire:click="selectOption({{ $currentQuestion->id }}, {{ $option->id }})"
                                    class="flex w-full items-start gap-3.5 rounded-xl border p-4 text-left transition {{ $isSelected ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600' : 'border-slate-200 bg-white hover:border-blue-300 hover:bg-slate-50/80' }}">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold transition {{ $isSelected ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $option->label }}
                                </span>
                                <span class="pt-0.5 text-sm leading-relaxed text-slate-800 sm:text-base">
                                    {{ $option->option_text }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200/80 pt-5">
                        <button type="button"
                                wire:click="previousQuestion"
                                @disabled($currentQuestionNumber <= 1)
                                class="ev-btn-secondary py-2.5 text-sm disabled:cursor-not-allowed disabled:opacity-40">
                            &larr; Sebelumnya
                        </button>

                        @if ($currentQuestionNumber < $totalQuestions)
                            <button type="button"
                                    wire:click="nextQuestion"
                                    class="ev-btn-primary py-2.5 text-sm">
                                Berikutnya &rarr;
                            </button>
                        @else
                            <button type="button"
                                    wire:click="openSubmitModal"
                                    class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700">
                                Kumpulkan Ujian
                            </button>
                        @endif
                    </div>
                @else
                    <div class="py-12 text-center text-sm text-slate-500">
                        Belum ada soal tersedia pada ujian ini.
                    </div>
                @endif
            </section>

            <!-- Panel Kanan: Khusus Navigasi Nomor Soal -->
            <aside class="space-y-4 lg:col-span-4">
                <div class="ev-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Navigasi Nomor Soal</h2>
                    <div class="mt-3 grid grid-cols-5 gap-2">
                        @foreach ($questions as $q)
                            @php
                                $isCurrent = $q->sort_order === $currentQuestionNumber;
                                $isAnswered = isset($selectedAnswers[$q->id]);
                            @endphp
                            <button type="button"
                                    wire:click="goToQuestion({{ $q->sort_order }})"
                                    class="flex h-10 items-center justify-center rounded-lg border text-xs font-bold transition {{ $isCurrent ? 'border-blue-700 bg-blue-700 text-white shadow-xs' : ($isAnswered ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'border-slate-200 bg-white text-slate-700 hover:border-blue-300 hover:bg-slate-50') }}">
                                {{ $q->sort_order }}
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded bg-blue-700"></span> Aktif</span>
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded border border-emerald-400 bg-emerald-100"></span> Terjawab</span>
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded border border-slate-300 bg-white"></span> Belum</span>
                    </div>

                    <button type="button"
                            wire:click="openSubmitModal"
                            class="ev-btn-secondary mt-5 w-full border-blue-200 bg-blue-50/50 py-2.5 text-sm text-blue-800 hover:border-blue-600 hover:bg-blue-700 hover:text-white">
                        Akhiri &amp; Kumpulkan Ujian
                    </button>
                </div>
            </aside>
        </div>

        <!-- Modal Konfirmasi Kumpul Ujian -->
        @if ($showSubmitModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
                <div class="ev-card w-full max-w-md p-6 shadow-xl">
                    <h2 class="text-lg font-bold text-slate-900">Konfirmasi Pengumpulan Ujian</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Anda telah menjawab <strong class="text-slate-900">{{ $answeredCount }} dari {{ $totalQuestions }}</strong> soal.
                        @if ($answeredCount < $totalQuestions)
                            Masih ada <strong class="text-slate-900">{{ $totalQuestions - $answeredCount }}</strong> soal yang belum dijawab.
                        @endif
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        Setelah dikumpulkan, jawaban tidak dapat diubah lagi.
                    </p>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                        <button type="button" wire:click="closeSubmitModal" class="ev-btn-secondary w-full py-2 text-sm sm:w-auto">
                            Kembali Mengerjakan
                        </button>
                        <button type="button" wire:click="submitExam" class="ev-btn-primary w-full py-2 text-sm sm:w-auto">
                            Ya, Kumpulkan Ujian
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
