@php
    $initialTab = session('login_tab', old('identifier') ? 'teacher' : 'student');
@endphp

<x-layouts::app title="Masuk">
    <div class="flex min-h-screen items-start justify-center bg-[#f6f7f9] px-4 py-8 sm:items-center">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="p-5 sm:p-8">
                <div class="flex flex-col">
                    <div class="mb-7 flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-700 text-sm font-bold text-white">
                                EV
                            </div>
                            <div>
                                <p class="text-sm font-bold tracking-tight text-slate-900">ExamVision</p>
                                <p class="text-xs text-slate-500">Portal Ujian Sekolah</p>
                            </div>
                        </div>
                        @if (config('examvision.demo_mode'))
                            <x-demo-badge label="MODE DEMO" />
                        @endif
                    </div>

                    <div>
                        <div>
                            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
                            <p class="mt-1 text-sm text-slate-500">Pilih jenis akun dan masukkan data yang terdaftar.</p>
                        </div>

                        @if (config('examvision.demo_mode'))
                            <div class="mt-4 rounded-lg border border-blue-100 bg-blue-50 px-3.5 py-2.5 text-xs leading-relaxed text-blue-900">
                                Mode demo aktif. Anda dapat menggunakan akun uji coba yang tersedia di bawah.
                            </div>
                        @endif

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
                                       value="{{ old('exam_code', config('examvision.demo_mode') ? $demoExamCode : '') }}"
                                       placeholder="Masukkan kode ujian"
                                       required
                                       class="ev-input mt-1.5 py-2.5 uppercase">
                            </div>

                            <div>
                                <label for="identity_number" class="block text-xs font-semibold text-slate-700">NIS / Nomor Identitas Siswa</label>
                                <input id="identity_number"
                                       name="identity_number"
                                       type="text"
                                       value="{{ old('identity_number') }}"
                                       placeholder="Masukkan NIS atau nomor identitas"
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
                                       placeholder="nama@sekolah.sch.id"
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

                    @if (config('examvision.demo_mode'))
                        <div class="mt-7 border-t border-slate-100 pt-5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-medium text-slate-800">Akun uji coba</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Isi formulir dengan data demo.</p>
                                </div>
                                <x-demo-badge label="DEMO" />
                            </div>
                            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <button type="button"
                                        onclick="window.fillDemoStudent()"
                                        class="rounded-lg border border-slate-200 px-3 py-2.5 text-left text-xs font-medium text-slate-700 transition hover:border-blue-300 hover:bg-blue-50">
                                    Isi akun siswa
                                </button>
                                <button type="button"
                                        onclick="window.fillDemoTeacher()"
                                        class="rounded-lg border border-slate-200 px-3 py-2.5 text-left text-xs font-medium text-slate-700 transition hover:border-blue-300 hover:bg-blue-50">
                                    Isi akun guru
                                </button>
                            </div>
                        </div>
                    @endif

                    <p class="mt-6 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
                        Ada kendala masuk? Hubungi guru pengawas.
                    </p>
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

        @if (config('examvision.demo_mode'))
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
        @endif
    </script>
</x-layouts::app>
