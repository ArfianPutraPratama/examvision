<div class="space-y-5"
     wire:poll.5s="refreshMonitoring"
     x-data="{
        initMonitor() {
            const syncFocus = (id) => window.ExamVisionTeacherMonitor?.setFocusedStudent(id);

            window.ExamVisionTeacherMonitor?.init({
                enabled: @js((bool) config('examvision.livekit.enabled')),
                examId: @js($exam?->id),
                endpoint: @js(route('api.livekit.token')),
            });
            window.ExamVisionRealtime?.connect(@js($exam?->id));
            syncFocus(@js($selectedStudentId));

            $wire.$watch('examId', (nextExamId) => {
                window.ExamVisionTeacherMonitor?.init({
                    enabled: @js((bool) config('examvision.livekit.enabled')),
                    examId: nextExamId ? Number(nextExamId) : null,
                    endpoint: @js(route('api.livekit.token')),
                });
                window.ExamVisionRealtime?.connect(nextExamId);
            });

            $wire.$watch('selectedStudentId', (studentId) => {
                syncFocus(studentId);
            });

            if (window.Livewire?.hook) {
                window.Livewire.hook('morph.updated', () => {
                    window.ExamVisionTeacherMonitor?.syncAllVisibleSlots();
                });
            }
        }
     }"
     x-init="initMonitor()">
    @if (! config('examvision.livekit.enabled'))
        <div class="ev-card px-5 py-3.5 text-xs text-slate-700">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold text-slate-900">
                    Streaming video ke dashboard guru membutuhkan LiveKit Server (<code class="ev-code-chip">LIVEKIT_ENABLED=true</code> di <code class="ev-code-chip">.env</code>).
                </p>
                <span id="teacher-livekit-badge" wire:ignore class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                    LiveKit Nonaktif (.env)
                </span>
            </div>
            <p class="mt-1.5 text-slate-500">
                Saat ini status kesiapan kamera dan screen share siswa tetap terbaca real-time dari database MySQL. Setelah mengisi konfigurasi LiveKit dan mengaktifkan <code>LIVEKIT_ENABLED=true</code>, thumbnail video kamera &amp; screen share live tampil otomatis di bawah.
            </p>
        </div>
    @else
        <div class="ev-card flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-xs">
            <span class="font-semibold text-slate-700">Koneksi LiveKit SFU Ruang Ujian</span>
            <span id="teacher-livekit-badge" wire:ignore class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                Menghubungkan...
            </span>
        </div>
    @endif

    <!-- Bar Atas: Pemilih Ujian & Metrik -->
    <div class="ev-card p-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 flex-wrap items-center gap-3">
                <div class="w-full min-w-0 sm:w-auto">
                    <label for="monitoring-exam-select" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Pilih Ruang Ujian
                    </label>
                    <select id="monitoring-exam-select"
                            wire:change="selectExam($event.target.value)"
                            class="ev-input mt-1 w-full min-w-0 py-1.5 font-semibold text-slate-800 sm:w-auto sm:max-w-md">
                        @forelse ($exams as $item)
                            <option value="{{ $item->id }}" @selected($item->id === $examId)>
                                {{ $item->code }} — {{ $item->title }} ({{ $item->status }})
                            </option>
                        @empty
                            <option value="">Belum ada ujian</option>
                        @endforelse
                    </select>
                </div>

                @if ($exam)
                    <div class="w-full min-w-0 sm:w-auto">
                        <label for="monitoring-ai-model" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Model perkiraan ekspresi
                        </label>
                        <select id="monitoring-ai-model"
                                wire:model="aiModelKey"
                                wire:change="updateAiModel"
                                class="ev-input mt-1 w-full min-w-0 py-1.5 font-semibold text-slate-800 sm:w-auto sm:max-w-xs">
                            @foreach (config('examvision.ai_service.models', []) as $key => $model)
                                <option value="{{ $key }}" @disabled(! $model['available'])>
                                    {{ $model['name'] }}{{ $model['available'] ? '' : ' (belum tersedia)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('aiModelKey')
                            <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                @if ($exam?->is_demo)
                    <x-demo-badge label="DATA DEMO · KAMERA PLACEHOLDER" />
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-semibold text-slate-700">
                    Terdaftar: {{ $summary['total'] }}
                </span>
                <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-700">
                    Online: {{ $summary['online'] }}
                </span>
                <span class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 font-semibold text-blue-700">
                    Ujian Berjalan: {{ $summary['in_progress'] }}
                </span>
                <span class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 font-semibold text-rose-700">
                    Terputus: {{ $summary['offline'] }}
                </span>
            </div>
        </div>

        <!-- Bar Filter & Pencarian -->
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $filters = [
                        'all' => 'Semua (' . $summary['total'] . ')',
                        'online' => 'Online (' . $summary['online'] . ')',
                        'offline' => 'Terputus / Belum (' . $summary['offline_or_not_started'] . ')',
                        'camera_issue' => 'Kamera Bermasalah (' . $summary['camera_issue'] . ')',
                        'screen_active' => 'Screen Share Aktif (' . $summary['screen_active'] . ')',
                    ];
                @endphp
                @foreach ($filters as $key => $label)
                    <button type="button"
                            wire:click="setFilter('{{ $key }}')"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $filter === $key ? 'bg-blue-700 text-white shadow-xs' : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="search"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari nama atau NIS..."
                       class="ev-input-sm w-48">

                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100/70 p-0.5 text-xs">
                    <button type="button"
                            wire:click="setGridMode('compact')"
                            class="rounded-md px-2.5 py-1 font-semibold transition {{ $gridMode === 'compact' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Kompak
                    </button>
                    <button type="button"
                            wire:click="setGridMode('comfortable')"
                            class="rounded-md px-2.5 py-1 font-semibold transition {{ $gridMode === 'comfortable' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Standar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Area Grid + Panel Detail Fokus -->
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <!-- Grid Peserta -->
        <div class="{{ $focusedParticipant ? 'lg:col-span-6' : 'lg:col-span-12' }}">
            @if (! $exam)
                <div class="ev-card p-10 text-center text-sm text-slate-500">
                    Pilih atau buat ujian terlebih dahulu untuk memantau peserta.
                </div>
            @elseif ($participants->isEmpty())
                <div class="ev-card p-10 text-center text-sm text-slate-500">
                    Tidak ada peserta yang sesuai dengan filter atau pencarian saat ini.
                </div>
            @else
                <div class="grid gap-3 {{ $focusedParticipant
                    ? 'grid-cols-2 sm:grid-cols-3'
                    : ($gridMode === 'compact'
                        ? 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5'
                        : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4') }}">
                    @foreach ($participants as $row)
                        @php
                            $student = $row['student'];
                            $isSelected = $selectedStudentId === $student->id;
                            $conn = $row['connection_status'];
                            $connBadgeVariant = match (true) {
                                $row['attempt_status'] === \App\Models\ExamAttempt::STATUS_NOT_STARTED => 'neutral',
                                $conn === \App\Models\ExamAttempt::CONNECTION_ONLINE => 'online',
                                $conn === \App\Models\ExamAttempt::CONNECTION_RECONNECTING => 'warning',
                                default => 'offline',
                            };
                            $connLabel = match (true) {
                                $row['attempt_status'] === \App\Models\ExamAttempt::STATUS_NOT_STARTED => 'Belum Join',
                                $conn === \App\Models\ExamAttempt::CONNECTION_ONLINE => 'Online',
                                $conn === \App\Models\ExamAttempt::CONNECTION_RECONNECTING => 'Menyambung',
                                default => 'Terputus',
                            };
                        @endphp

                        <button type="button"
                                wire:key="participant-card-{{ $student->id }}"
                                wire:click="selectParticipant({{ $student->id }})"
                                class="flex flex-col rounded-xl border bg-white p-3.5 text-left shadow-xs transition hover:border-blue-300 {{ $isSelected ? 'border-blue-600 ring-2 ring-blue-600/20' : 'border-slate-200/90' }}">
                            <!-- Thumbnail Kamera (LiveKit jika aktif, status jujur jika belum) -->
                            <div class="relative flex aspect-video w-full flex-col items-center justify-center overflow-hidden rounded-lg border border-slate-700/70 bg-[#0f172a] px-2 text-center text-slate-200">
                                <div wire:ignore
                                     data-lk-student-cam="{{ $student->id }}"
                                     class="absolute inset-0 z-10 overflow-hidden rounded-lg">
                                    <div data-lk-placeholder class="hidden"></div>
                                </div>

                                @if ($student->is_demo)
                                    <span class="absolute top-1.5 left-1.5 z-20 rounded bg-amber-400/20 px-1.5 py-0.5 text-[9px] font-bold tracking-wider text-amber-200 uppercase">
                                        DEMO
                                    </span>
                                @endif
                                @if ($row['face_detected'] && $row['bounding_box'])
                                    @php
                                        $box = $row['bounding_box'];
                                        $boxWidth = max(1, (int) ($box['image_width'] ?? 1));
                                        $boxHeight = max(1, (int) ($box['image_height'] ?? 1));
                                    @endphp
                                    <div data-ai-face-box="{{ $student->id }}"
                                         class="pointer-events-none absolute z-30 rounded border-2 border-lime-300"
                                         style="left: {{ ($box['x'] / $boxWidth) * 100 }}%; top: {{ ($box['y'] / $boxHeight) * 100 }}%; width: {{ ($box['width'] / $boxWidth) * 100 }}%; height: {{ ($box['height'] / $boxHeight) * 100 }}%">
                                        <span data-ai-face-label class="absolute top-0 left-0 z-10 whitespace-nowrap rounded-br bg-lime-300/95 px-1.5 py-0.5 text-[9px] leading-none font-bold text-slate-950 shadow">
                                            {{ $row['emotion'] }}{{ $row['emotion_confidence'] !== null ? ' · ' . number_format($row['emotion_confidence'] * 100, 1) . '%' : '' }}
                                        </span>
                                    </div>
                                @else
                                    <div data-ai-face-box="{{ $student->id }}" class="pointer-events-none absolute z-30 hidden rounded border-2 border-lime-300">
                                        <span data-ai-face-label class="absolute top-0 left-0 z-10 whitespace-nowrap rounded-br bg-lime-300/95 px-1.5 py-0.5 text-[9px] leading-none font-bold text-slate-950 shadow"></span>
                                    </div>
                                @endif
                                @if ($row['seat_number'])
                                    <span class="absolute top-1.5 right-1.5 z-20 rounded bg-slate-900/90 px-1.5 py-0.5 text-[10px] font-semibold text-slate-200">
                                        {{ $row['seat_number'] }}
                                    </span>
                                @endif

                                @if ($row['has_camera_issue'])
                                    <span class="text-[11px] font-semibold text-amber-300">Kamera Bermasalah</span>
                                    <span class="mt-0.5 text-[10px] text-slate-400">Izin ditolak / cek</span>
                                @elseif ($row['camera_status'] === \App\Models\ExamAttempt::CAMERA_READY)
                                    <span class="text-[11px] font-semibold text-emerald-300">Kamera Aktif (Siswa)</span>
                                    <span class="mt-0.5 text-[10px] text-slate-400">
                                        {{ config('examvision.livekit.enabled') ? 'Menunggu stream LiveKit...' : 'LiveKit belum aktif (.env)' }}
                                    </span>
                                @else
                                    <span class="text-[11px] font-semibold text-slate-200">Kamera Placeholder</span>
                                    <span class="mt-0.5 text-[10px] text-slate-400">Belum dinyalakan siswa</span>
                                @endif

                                @if ($row['is_screen_active'])
                                    <span class="relative z-20 mt-1 rounded bg-emerald-500/20 px-1.5 py-0.5 text-[9px] font-semibold text-emerald-300">
                                        Screen Share Aktif
                                    </span>
                                @endif
                            </div>

                            <!-- Identitas & Status -->
                            <div class="mt-2.5 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-slate-900">{{ $student->name }}</p>
                                    <p class="text-[11px] text-slate-500">NIS {{ $student->identity_number }}</p>
                                </div>
                                <x-status-pill :variant="$connBadgeVariant" :label="$connLabel" />
                            </div>

                            <!-- Nomor Soal & Progres -->
                            <div class="mt-2.5 space-y-1.5">
                                <div data-ai-prediction="{{ $student->id }}"
                                     class="flex items-center justify-between gap-2 rounded-md bg-slate-50 px-2 py-1 text-[10px]">
                                    <span class="truncate text-slate-600">
                                        Ekspresi: <strong data-ai-label class="text-slate-800">{{ $row['face_detected'] ? $row['emotion'] : 'Belum ada prediksi wajah' }}</strong>
                                    </span>
                                    <span data-ai-confidence class="shrink-0 font-semibold text-slate-700">
                                        {{ $row['face_detected'] && $row['emotion_confidence'] !== null ? number_format($row['emotion_confidence'] * 100, 1) . '%' : '—' }}
                                    </span>
                                    <span data-ai-state class="sr-only">{{ $row['face_detected'] ? 'Wajah terdeteksi' : 'Tidak ada wajah' }}</span>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-600">
                                    <span>
                                        {{ $row['current_question_number'] > 0 ? 'Soal #' . $row['current_question_number'] : 'Belum mulai' }}
                                    </span>
                                    <span class="font-semibold text-slate-800">
                                        {{ $row['answered_count'] }}/{{ $totalQuestions }}
                                    </span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-blue-600 transition-all"
                                         style="width: {{ $row['progress_percent'] }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-slate-500">
                                    <span>
                                        @if ($row['attempt_status'] === \App\Models\ExamAttempt::STATUS_SUBMITTED)
                                            Dikumpulkan
                                        @elseif ($row['attempt_status'] === \App\Models\ExamAttempt::STATUS_EXPIRED)
                                            Waktu Habis
                                        @elseif ($row['attempt_status'] === \App\Models\ExamAttempt::STATUS_IN_PROGRESS)
                                            Sedang Ujian
                                        @else
                                            Menunggu
                                        @endif
                                    </span>
                                    <span class="font-mono font-semibold text-slate-700">{{ $row['remaining_time'] }}</span>
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Panel Detail Fokus Satu Siswa -->
        @if ($focusedParticipant)
            @php
                $focusStudent = $focusedParticipant['student'];
                $focusAttempt = $focusedParticipant['attempt'];
            @endphp
            <aside class="lg:col-span-6">
                <div class="ev-card sticky top-20 space-y-4 p-5">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-200/80 pb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">{{ $focusStudent->name }}</h2>
                                @if ($focusStudent->is_demo)
                                    <x-demo-badge />
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">
                                NIS: {{ $focusStudent->identity_number }}
                                @if ($focusedParticipant['seat_number'])
                                    · Kursi {{ $focusedParticipant['seat_number'] }}
                                @endif
                            </p>
                        </div>
                        <button type="button" wire:click="closeDetail" class="ev-btn-secondary py-1">
                            Tutup
                        </button>
                    </div>

                    <!-- Fokus Kamera & Screen Share (LiveKit jika aktif, status jujur jika belum) -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div wire:key="focus-cam-wrapper-{{ $focusStudent->id }}"
                             data-preview-container
                             class="relative flex aspect-video flex-col items-center justify-center overflow-hidden rounded-lg border border-slate-700/70 bg-[#0f172a] p-3 text-center text-slate-200">
                            @php
                                $focusFrame = $focusedParticipant['bounding_box'] ?? [];
                                $focusFrameWidth = max(1, (int) ($focusFrame['image_width'] ?? 16));
                                $focusFrameHeight = max(1, (int) ($focusFrame['image_height'] ?? 9));
                            @endphp
                            <div data-preview-stage
                                 class="absolute inset-0"
                                 style="--preview-ratio: {{ $focusFrameWidth / $focusFrameHeight }}">
                                <div wire:ignore
                                     wire:key="focus-cam-slot-{{ $focusStudent->id }}"
                                     data-lk-focus-cam="{{ $focusStudent->id }}"
                                     class="absolute inset-0 z-10 overflow-hidden rounded-lg">
                                    <div data-lk-placeholder class="hidden"></div>
                                </div>
                                @if ($focusedParticipant['face_detected'] && $focusedParticipant['bounding_box'])
                                    @php
                                        $focusBox = $focusedParticipant['bounding_box'];
                                        $focusBoxWidth = max(1, (int) ($focusBox['image_width'] ?? 1));
                                        $focusBoxHeight = max(1, (int) ($focusBox['image_height'] ?? 1));
                                    @endphp
                                    <div data-ai-face-box="{{ $focusStudent->id }}"
                                         class="pointer-events-none absolute z-30 rounded border-2 border-lime-300"
                                         style="left: {{ ($focusBox['x'] / $focusBoxWidth) * 100 }}%; top: {{ ($focusBox['y'] / $focusBoxHeight) * 100 }}%; width: {{ ($focusBox['width'] / $focusBoxWidth) * 100 }}%; height: {{ ($focusBox['height'] / $focusBoxHeight) * 100 }}%">
                                        <span data-ai-face-label class="absolute top-0 left-0 z-10 whitespace-nowrap rounded-br bg-lime-300/95 px-1.5 py-0.5 text-[9px] leading-none font-bold text-slate-950 shadow">
                                            {{ $focusedParticipant['emotion'] }}{{ $focusedParticipant['emotion_confidence'] !== null ? ' · ' . number_format($focusedParticipant['emotion_confidence'] * 100, 1) . '%' : '' }}
                                        </span>
                                    </div>
                                @else
                                    <div data-ai-face-box="{{ $focusStudent->id }}" class="pointer-events-none absolute z-30 hidden rounded border-2 border-lime-300">
                                        <span data-ai-face-label class="absolute top-0 left-0 z-10 whitespace-nowrap rounded-br bg-lime-300/95 px-1.5 py-0.5 text-[9px] leading-none font-bold text-slate-950 shadow"></span>
                                    </div>
                                @endif
                            </div>
                            <button type="button"
                                    data-preview-fullscreen
                                    aria-label="Perbesar preview kamera siswa"
                                    title="Perbesar preview kamera"
                                    class="absolute top-2 right-2 z-40 inline-flex h-8 w-8 items-center justify-center rounded-md border border-white/20 bg-slate-950/75 text-white shadow transition hover:bg-slate-800 focus:ring-2 focus:ring-white/70 focus:outline-none">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3m13 5h3a2 2 0 0 0 2-2v-3"/>
                                </svg>
                            </button>
                            <span class="rounded bg-blue-500/20 px-2 py-0.5 text-[10px] font-bold text-blue-200">KAMERA SISWA</span>
                            <p class="mt-2 text-xs font-semibold">
                                @if ($focusedParticipant['has_camera_issue'])
                                    Izin Kamera Bermasalah
                                @elseif ($focusedParticipant['camera_status'] === \App\Models\ExamAttempt::CAMERA_READY)
                                    Kamera Siswa Aktif
                                @else
                                    Kamera Belum Dinyalakan
                                @endif
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-400">
                                {{ config('examvision.livekit.enabled') ? 'Menunggu stream LiveKit...' : 'Aktifkan LiveKit (.env) untuk melihat video' }}
                            </p>
                        </div>

                        <div wire:key="focus-screen-wrapper-{{ $focusStudent->id }}"
                             data-preview-container
                             class="relative flex aspect-video flex-col items-center justify-center overflow-hidden rounded-lg border border-slate-700/70 bg-[#0f172a] p-3 text-center text-slate-200">
                            <div data-preview-stage class="absolute inset-0" style="--preview-ratio: 1.7777778">
                                <div wire:ignore
                                     wire:key="focus-screen-slot-{{ $focusStudent->id }}"
                                     data-lk-focus-screen="{{ $focusStudent->id }}"
                                     class="absolute inset-0 z-10 overflow-hidden rounded-lg">
                                    <div data-lk-placeholder class="hidden"></div>
                                </div>
                            </div>
                            <button type="button"
                                    data-preview-fullscreen
                                    aria-label="Perbesar preview screen share"
                                    title="Perbesar preview screen share"
                                    class="absolute top-2 right-2 z-40 inline-flex h-8 w-8 items-center justify-center rounded-md border border-white/20 bg-slate-950/75 text-white shadow transition hover:bg-slate-800 focus:ring-2 focus:ring-white/70 focus:outline-none">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3m13 5h3a2 2 0 0 0 2-2v-3"/>
                                </svg>
                            </button>
                            <span class="rounded bg-blue-500/20 px-2 py-0.5 text-[10px] font-bold text-blue-200">SCREEN SHARE</span>
                            <p class="mt-2 text-xs font-semibold">
                                {{ $focusedParticipant['is_screen_active'] ? 'Berbagi Layar Aktif' : 'Belum Berbagi Layar' }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-400">
                                {{ config('examvision.livekit.enabled') ? 'Menunggu stream layar siswa...' : 'Aktifkan LiveKit (.env) untuk melihat layar' }}
                            </p>
                        </div>
                    </div>

                    <!-- Soal Yang Sedang Dibuka (Tanpa Kunci Jawaban Default) -->
                    <div class="rounded-lg border border-slate-200/80 bg-slate-50/80 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                Soal Aktif: {{ $focusedParticipant['current_question_number'] > 0 ? 'Nomor #' . $focusedParticipant['current_question_number'] : 'Belum Mulai' }}
                            </h3>
                            <span class="text-xs font-semibold text-slate-700">
                                {{ $focusedParticipant['answered_count'] }} / {{ $totalQuestions }} terjawab
                            </span>
                        </div>

                        @if ($focusedQuestion)
                            <p class="mt-2 text-xs leading-relaxed text-slate-800">{{ $focusedQuestion->prompt }}</p>
                            <ul class="mt-2 space-y-1 text-xs">
                                @foreach ($focusedQuestion->options as $opt)
                                    @php
                                        $showAnswerKey = $exam->allow_teacher_answer_key && $opt->is_correct;
                                    @endphp
                                    <li class="rounded-lg border px-2.5 py-1.5 {{ $showAnswerKey ? 'border-emerald-300 bg-emerald-50 font-semibold text-emerald-900' : 'border-slate-200 bg-white text-slate-700' }}">
                                        <strong>{{ $opt->label }}.</strong> {{ $opt->option_text }}
                                    </li>
                                @endforeach
                            </ul>
                            @if (! $exam->allow_teacher_answer_key)
                                <p class="mt-2 text-[11px] text-slate-500">
                                    Kunci jawaban disembunyikan selama ujian sesuai kebijakan ujian.
                                </p>
                            @endif
                        @else
                            <p class="mt-2 text-xs text-slate-500">Siswa belum membuka soal ujian.</p>
                        @endif
                    </div>

                    <!-- Matriks Progres Nomor Soal -->
                    @if ($totalQuestions > 0)
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Status Jawaban per Nomor</h3>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @for ($num = 1; $num <= $totalQuestions; $num++)
                                    @php
                                        $isDone = in_array($num, $focusedAnsweredNumbers, true);
                                        $isCurrent = $focusedParticipant['current_question_number'] === $num;
                                    @endphp
                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-md border text-[11px] font-bold {{ $isCurrent ? 'border-blue-700 bg-blue-700 text-white' : ($isDone ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-500') }}">
                                        {{ $num }}
                                    </span>
                                @endfor
                            </div>
                        </div>
                    @endif

                    <!-- Perkiraan ekspresi wajah, hanya informasi pendukung -->
                    <div data-ai-prediction="{{ $focusStudent->id }}" class="rounded-lg border border-slate-200/80 bg-slate-50/80 p-3.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-800">Perkiraan Ekspresi Wajah</span>
                            <span data-ai-confidence class="ev-code-chip text-[10px]">
                                {{ $focusedParticipant['face_detected'] && $focusedParticipant['emotion_confidence'] !== null ? number_format($focusedParticipant['emotion_confidence'] * 100, 1) . '%' : '—' }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-slate-600">
                            Status: <strong data-ai-state>{{ $focusedParticipant['face_detected'] ? 'Wajah terdeteksi' : ($focusAttempt?->ai_captured_at ? 'Wajah tidak terdeteksi' : 'Belum ada hasil inferensi') }}</strong>.
                            Perkiraan: <strong data-ai-label>{{ $focusedParticipant['face_detected'] ? $focusedParticipant['emotion'] : '—' }}</strong>
                        </p>
                        <p class="mt-1 text-[11px] text-slate-500">
                            Model: {{ config('examvision.ai_service.models.' . ($focusAttempt?->ai_model_key ?? $exam->ai_model_key) . '.name', 'VGG-Face FER2013') }}
                            @if ($focusAttempt?->ai_captured_at)
                                · diperbarui {{ $focusAttempt->ai_captured_at->format('H:i:s') }}
                            @endif
                        </p>
                        <p class="mt-1 text-[11px] text-slate-500">
                            Hasil ini hanya perkiraan ekspresi, bukan penilaian psikologis atau bukti kecurangan, dan tidak memengaruhi nilai.
                        </p>
                    </div>

                    <!-- Log Event Teknis Terbaru -->
                    @if ($focusedEvents->isNotEmpty())
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Event Teknis Terbaru</h3>
                            <ul class="mt-2 max-h-36 space-y-1.5 overflow-y-auto text-[11px] text-slate-600">
                                @foreach ($focusedEvents as $event)
                                    <li class="flex items-center justify-between rounded-lg border border-slate-200/70 bg-slate-50 px-2.5 py-1.5">
                                        <span class="font-medium text-slate-800">{{ $event->event_type }}</span>
                                        <span class="font-mono text-slate-500">{{ $event->occurred_at?->format('H:i:s') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </aside>
        @endif
    </div>
</div>
