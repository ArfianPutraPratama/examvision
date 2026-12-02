<x-layouts::app title="Akses Dibatasi (403)">
    <div class="min-h-screen flex items-center justify-center px-4 py-10">
        <div class="ev-card w-full max-w-lg p-7 sm:p-8">
            <span class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold tracking-wide text-rose-700">
                403 · AKSES DIBATASI
            </span>

            <h1 class="mt-4 text-xl font-bold text-slate-900">Halaman Ini Khusus Peran Lain</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                {{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman ini.' }}
            </p>

            @auth
                <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50/80 p-4 text-xs text-slate-700 space-y-1">
                    <p>Anda saat ini masuk sebagai: <strong class="text-slate-900">{{ auth()->user()->name }}</strong></p>
                    <p>Peran aktif: <strong class="text-slate-900">{{ auth()->user()->isTeacher() ? 'Guru Pengawas' : 'Siswa' }}</strong></p>
                    <p class="pt-1 text-slate-500">
                        Jika Anda ingin masuk menggunakan akun {{ auth()->user()->isTeacher() ? 'Siswa' : 'Guru' }}, klik <strong>Keluar &amp; Ganti Akun</strong> terlebih dahulu.
                    </p>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ auth()->user()->isTeacher() ? route('teacher.dashboard') : route('student.exams.index') }}"
                       class="ev-btn-secondary py-2.5">
                        Kembali ke Portal Saya
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="ev-btn-primary py-2.5">
                            Keluar &amp; Ganti Akun
                        </button>
                    </form>
                </div>
            @else
                <div class="mt-6">
                    <a href="{{ route('login') }}" class="ev-btn-primary py-2.5">
                        Ke Halaman Login
                    </a>
                </div>
            @endauth
        </div>
    </div>
</x-layouts::app>
