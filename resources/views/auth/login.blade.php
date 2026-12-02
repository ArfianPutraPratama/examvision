@php
    $initialTab = session('login_tab', old('identifier') ? 'teacher' : 'student');
@endphp

<x-layouts::app title="Masuk">
    <div class="ev-bg-dots min-h-screen flex items-center justify-center px-4 py-8 sm:px-6 lg:py-12">
        <div class="w-full max-w-[1040px] rounded-[24px] border border-slate-200/90 bg-white p-2.5 shadow-[0_20px_50px_-18px_rgba(15,27,61,0.16)] sm:p-3">
            <div class="grid grid-cols-1 lg:grid-cols-12">
                <!-- Panel Kiri: Showcase Editorial (Inset Card) -->
                <div class="relative flex flex-col justify-between overflow-hidden rounded-[18px] bg-gradient-to-br from-[#0f1b3d] via-[#15285c] to-[#1e3a8a] p-7 text-white sm:p-8 lg:col-span-6">
                    <!-- Aksen Cahaya Geometris Halus -->
                    <div class="pointer-events-none absolute -top-24 -right-24 h-64 w-64 rounded-full bg-blue-400/15 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 -left-16 h-64 w-64 rounded-full bg-sky-400/10 blur-3xl"></div>

                    <!-- Header Brand -->
                    <div class="relative z-10 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/20 bg-white/10 shadow-xs backdrop-blur-xs">
                                <svg class="h-5 w-5 text-blue-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </div>
                            <div>
                                <span class="text-base font-bold tracking-tight text-white">ExamVision</span>
                                <p class="text-[11px] text-blue-200/80">Smart Exam &amp; Class Proctoring</p>
                            </div>
                        </div>

                        <span class="rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[10px] font-semibold tracking-wider text-blue-100 uppercase">
                            DEMO TAHAP 1
                        </span>
                    </div>

                    <!-- Headline + Mini Visual Preview UI -->
                    <div class="relative z-10 my-8 space-y-6">
                        <div>
                            <h2 class="text-2xl font-bold leading-snug tracking-tight text-white sm:text-[26px]">
                                Ujian lebih tenang, fokus, dan terawasi secara transparan.
                            </h2>
                            <p class="mt-2.5 text-xs leading-relaxed text-blue-100/80 sm:text-sm">
                                Dirancang untuk ruang ujian sekolah yang nyaman — tanpa perekaman diam-diam dan dengan penyimpanan jawaban otomatis yang andal.
                            </p>
                        </div>

                        <!-- Mini Pratinjau UI Pengawasan (Ilustrasi Ringan) -->
                        <div class="rounded-2xl border border-white/15 bg-white/[0.07] p-4 backdrop-blur-xs">
                            <div class="flex items-center justify-between border-b border-white/10 pb-3">
                                <div class="flex items-center gap-2">
                                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                                    <span class="text-xs font-semibold text-white">Ruang Pengawasan Langsung</span>
                                </div>
                                <span class="rounded-md bg-emerald-400/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-200">
                                    MySQL Autosave
                                </span>
                            </div>

                            <div class="mt-3.5 grid grid-cols-3 gap-2.5">
                                <div class="rounded-xl border border-white/10 bg-white/[0.06] p-2.5">
                                    <p class="text-[10px] text-blue-200/75">Kapasitas</p>
                                    <p class="mt-0.5 text-sm font-bold text-white">50 PC</p>
                                    <p class="mt-0.5 text-[10px] text-blue-200/70">per ruang</p>
                                </div>
                                <div class="rounded-xl border border-white/10 bg-white/[0.06] p-2.5">
                                    <p class="text-[10px] text-blue-200/75">Media Siswa</p>
                                    <p class="mt-0.5 text-sm font-bold text-white">{{ config('examvision.livekit.enabled') ? 'LiveKit' : 'Siap' }}</p>
                                    <p class="mt-0.5 text-[10px] text-emerald-300">Kontrol izin</p>
                                </div>
                                <div class="rounded-xl border border-white/10 bg-white/[0.06] p-2.5">
                                    <p class="text-[10px] text-blue-200/75">Keamanan</p>
                                    <p class="mt-0.5 text-sm font-bold text-white">Terjadwal</p>
                                    <p class="mt-0.5 text-[10px] text-blue-200/70">Waktu WIB</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Strip Fitur Ringkas -->
                    <div class="relative z-10 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-white/10 pt-4 text-[11px] text-blue-100/80">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            Jawaban tersimpan real-time
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-sky-300"></span>
                            Indikator kamera transparan
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-blue-300"></span>
                            Tanpa penalti otomatis AI
                        </span>
                    </div>
                </div>

                <!-- Panel Kanan: Form Login Minimalis & Seimbang -->
                <div class="flex flex-col justify-between p-6 sm:p-9 lg:col-span-6">
                    <div>
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-blue-700 uppercase">Selamat Datang</p>
                            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Masuk ke ExamVision</h1>
                            <p class="mt-1 text-sm text-slate-500">Pilih peran akun Anda untuk masuk ke portal ujian atau pengawasan.</p>
                        </div>

                        <!-- Switcher Peran -->
                        <div class="mt-6 grid grid-cols-2 gap-1.5 rounded-xl border border-slate-200/90 bg-slate-100/80 p-1" role="tablist">
                            <button id="tab-btn-student"
                                    type="button"
                                    role="tab"
                                    onclick="window.switchLoginTab('student')"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-xs font-semibold transition sm:text-sm {{ $initialTab === 'student' ? 'bg-white text-blue-700 shadow-xs ring-1 ring-slate-200/70' : 'text-slate-600 hover:text-slate-900' }}">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                                    <path d="M6 12v5c3 3 9 3 12 0v-5" />
                                </svg>
                                <span>Masuk Siswa</span>
                            </button>
                            <button id="tab-btn-teacher"
                                    type="button"
                                    role="tab"
                                    onclick="window.switchLoginTab('teacher')"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-xs font-semibold transition sm:text-sm {{ $initialTab === 'teacher' ? 'bg-white text-blue-700 shadow-xs ring-1 ring-slate-200/70' : 'text-slate-600 hover:text-slate-900' }}">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                                <span>Masuk Guru</span>
                            </button>
                        </div>

                        @if ($errors->any())
                            <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 sm:text-sm">
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Form Login Siswa -->
                        <form id="login-form-student"
                              method="POST"
                              action="{{ route('login.student') }}"
                              class="mt-6 space-y-4 {{ $initialTab === 'student' ? '' : 'hidden' }}">
                            @csrf
                            <div>
                                <label for="exam_code" class="block text-xs font-semibold text-slate-700">Kode Ujian</label>
                                <input id="exam_code"
                                       name="exam_code"
                                       type="text"
                                       value="{{ old('exam_code', $demoExamCode) }}"
                                       placeholder="Contoh: DEMO-MAT-10"
                                       required
                                       class="ev-input mt-1.5 py-2.5 uppercase">
                            </div>

                            <div>
                                <label for="identity_number" class="block text-xs font-semibold text-slate-700">NIS / Nomor Identitas Siswa</label>
                                <input id="identity_number"
                                       name="identity_number"
                                       type="text"
                                       value="{{ old('identity_number') }}"
                                       placeholder="Contoh: 2026001"
                                       required
                                       class="ev-input mt-1.5 py-2.5">
                            </div>

                            <div>
                                <label for="student_password" class="block text-xs font-semibold text-slate-700">PIN / Password Ujian</label>
                                <div class="relative mt-1.5">
                                    <input id="student_password"
                                           name="password"
                                           type="password"
                                           placeholder="Masukkan PIN siswa"
                                           required
                                           class="ev-input py-2.5 pr-11">
                                    <button type="button"
                                            onclick="window.togglePasswordVisibility('student_password', this)"
                                            aria-label="Tampilkan atau sembunyikan PIN"
                                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-700">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="ev-btn-primary mt-2 w-full py-3 text-sm">
                                <span>Masuk sebagai Siswa</span>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14" />
                                    <path d="m12 5 7 7-7 7" />
                                </svg>
                            </button>
                        </form>

                        <!-- Form Login Guru -->
                        <form id="login-form-teacher"
                              method="POST"
                              action="{{ route('login.teacher') }}"
                              class="mt-6 space-y-4 {{ $initialTab === 'teacher' ? '' : 'hidden' }}">
                            @csrf
                            <div>
                                <label for="teacher_identifier" class="block text-xs font-semibold text-slate-700">Email atau NIP Guru</label>
                                <input id="teacher_identifier"
                                       name="identifier"
                                       type="text"
                                       value="{{ old('identifier') }}"
                                       placeholder="guru@demo.examvision.local"
                                       required
                                       class="ev-input mt-1.5 py-2.5">
                            </div>

                            <div>
                                <label for="teacher_password" class="block text-xs font-semibold text-slate-700">Password Guru</label>
                                <div class="relative mt-1.5">
                                    <input id="teacher_password"
                                           name="password"
                                           type="password"
                                           placeholder="Masukkan password"
                                           required
                                           class="ev-input py-2.5 pr-11">
                                    <button type="button"
                                            onclick="window.togglePasswordVisibility('teacher_password', this)"
                                            aria-label="Tampilkan atau sembunyikan password"
                                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-700">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="ev-btn-primary mt-2 w-full py-3 text-sm">
                                <span>Masuk sebagai Guru</span>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14" />
                                    <path d="m12 5 7 7-7 7" />
                                </svg>
                            </button>
                        </form>
                    </div>

                    <!-- Akses Cepat Uji Coba (Rapi di Bagian Bawah Form) -->
                    <div class="mt-7 rounded-xl border border-slate-200/80 bg-slate-50/90 p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-600">Uji Coba Akun Lokal</span>
                            <x-demo-badge label="DEMO" />
                        </div>
                        <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <button type="button"
                                    onclick="window.fillDemoStudent()"
                                    class="flex flex-col items-start rounded-lg border border-slate-200 bg-white px-3 py-2 text-left transition hover:border-blue-300 hover:bg-blue-50/50">
                                <span class="text-[11px] font-semibold text-blue-700">Isi Form Siswa DEMO</span>
                                <span class="mt-0.5 text-[10px] text-slate-500">DEMO-MAT-10 · 2026001 · demo1234</span>
                            </button>
                            <button type="button"
                                    onclick="window.fillDemoTeacher()"
                                    class="flex flex-col items-start rounded-lg border border-slate-200 bg-white px-3 py-2 text-left transition hover:border-blue-300 hover:bg-blue-50/50">
                                <span class="text-[11px] font-semibold text-blue-700">Isi Form Guru DEMO</span>
                                <span class="mt-0.5 text-[10px] text-slate-500">GURU-DEMO-01 · password</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.switchLoginTab = function (role) {
            const isTeacher = role === 'teacher';
            const studentForm = document.getElementById('login-form-student');
            const teacherForm = document.getElementById('login-form-teacher');
            const studentBtn = document.getElementById('tab-btn-student');
            const teacherBtn = document.getElementById('tab-btn-teacher');

            studentForm?.classList.toggle('hidden', isTeacher);
            teacherForm?.classList.toggle('hidden', !isTeacher);

            if (studentBtn && teacherBtn) {
                const base = 'inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-xs font-semibold transition sm:text-sm ';
                studentBtn.className = base + (!isTeacher ? 'bg-white text-blue-700 shadow-xs ring-1 ring-slate-200/70' : 'text-slate-600 hover:text-slate-900');
                teacherBtn.className = base + (isTeacher ? 'bg-white text-blue-700 shadow-xs ring-1 ring-slate-200/70' : 'text-slate-600 hover:text-slate-900');
            }
        };

        window.togglePasswordVisibility = function (inputId, button) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button?.classList.toggle('text-blue-700', !showing);
            button?.classList.toggle('text-slate-400', showing);
        };

        window.fillDemoStudent = function () {
            window.switchLoginTab('student');
            document.getElementById('exam_code').value = 'DEMO-MAT-10';
            document.getElementById('identity_number').value = '2026001';
            document.getElementById('student_password').value = 'demo1234';
        };

        window.fillDemoTeacher = function () {
            window.switchLoginTab('teacher');
            document.getElementById('teacher_identifier').value = 'guru@demo.examvision.local';
            document.getElementById('teacher_password').value = 'password';
        };
    </script>
</x-layouts::app>
