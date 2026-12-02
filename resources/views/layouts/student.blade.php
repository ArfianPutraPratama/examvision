@props([
    'title' => 'Area Siswa',
])

<x-layouts::app :title="$title">
    <div class="min-h-screen flex flex-col bg-[#f6f7f9]">
        <header class="sticky top-0 z-30 border-b border-blue-800 bg-blue-700 text-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <a href="{{ route('student.exams.index') }}" class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-xs font-bold tracking-tight text-blue-700 shadow-xs">
                            EV
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold tracking-tight text-white">ExamVision</span>
                                @if (config('examvision.demo_mode'))
                                    <x-demo-badge />
                                @endif
                            </div>
                            <p class="text-[11px] text-blue-100">Portal Ujian Siswa</p>
                        </div>
                    </a>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    @auth
                        <div class="hidden text-right sm:block">
                            <p class="text-xs font-semibold text-white sm:text-sm">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-blue-100">NIS: {{ auth()->user()->identity_number }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-white/30 bg-transparent px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-white/10 focus:ring-2 focus:ring-white/30 focus:outline-none">
                                Keluar
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
            @if (session('status'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</x-layouts::app>
