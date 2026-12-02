@props([
    'title' => 'Dashboard Guru',
])

@php
    $navGroups = [
        [
            'heading' => 'Utama',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'route' => 'teacher.dashboard',
                    'active' => request()->routeIs('teacher.dashboard'),
                    'icon' => 'home',
                ],
            ],
        ],
        [
            'heading' => 'Persiapan Ujian',
            'items' => [
                [
                    'label' => 'Ujian',
                    'route' => 'teacher.exams.index',
                    'active' => request()->routeIs('teacher.exams.*') && ! request()->routeIs('teacher.exams.participants'),
                    'icon' => 'document',
                ],
                [
                    'label' => 'Siswa & Kelas',
                    'route' => 'teacher.students.index',
                    'active' => request()->routeIs('teacher.students.*'),
                    'icon' => 'users',
                ],
                [
                    'label' => 'Peserta',
                    'route' => 'teacher.participants.index',
                    'active' => request()->routeIs('teacher.participants.*') || request()->routeIs('teacher.exams.participants'),
                    'icon' => 'clipboard',
                ],
            ],
        ],
        [
            'heading' => 'Pengawasan',
            'items' => [
                [
                    'label' => 'Monitoring',
                    'route' => 'teacher.monitoring',
                    'active' => request()->routeIs('teacher.monitoring'),
                    'icon' => 'monitor',
                ],
                [
                    'label' => 'Riwayat',
                    'route' => 'teacher.history',
                    'active' => request()->routeIs('teacher.history'),
                    'icon' => 'clock',
                ],
            ],
        ],
    ];

    $flatNavItems = collect($navGroups)->pluck('items')->flatten(1);
    $userInitials = collect(explode(' ', trim(auth()->user()->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->join('') ?: 'GR';
@endphp

<x-layouts::app :title="$title">
    <div class="min-h-screen flex bg-[#f6f7f9]">
        <!-- Sidebar Guru (Editorial Light Sidebar) -->
        <aside class="hidden w-64 shrink-0 flex-col border-r border-slate-200/90 bg-white lg:flex">
            <div class="border-b border-slate-200/80 px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-700 text-xs font-bold tracking-tight text-white shadow-xs">
                        EV
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-sm font-bold tracking-tight text-slate-900">ExamVision</span>
                            @if (config('examvision.demo_mode'))
                                <span class="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[9px] font-semibold tracking-wider text-amber-700 uppercase">DEMO</span>
                            @endif
                        </div>
                        <p class="truncate text-[11px] text-slate-500">Panel Pengawas Guru</p>
                    </div>
                </div>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-5" aria-label="Navigasi Guru">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="px-3 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">{{ $group['heading'] }}</p>
                        <div class="mt-1.5 space-y-0.5">
                            @foreach ($group['items'] as $item)
                                <a href="{{ route($item['route']) }}"
                                   class="group flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] transition {{ $item['active'] ? 'bg-blue-600 font-semibold text-white shadow-sm' : 'font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                                    @if ($item['icon'] === 'home')
                                        <svg class="h-4 w-4 shrink-0 {{ $item['active'] ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z" />
                                        </svg>
                                    @elseif ($item['icon'] === 'document')
                                        <svg class="h-4 w-4 shrink-0 {{ $item['active'] ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                            <polyline points="14 2 14 8 20 8" />
                                            <line x1="8" y1="13" x2="16" y2="13" />
                                            <line x1="8" y1="17" x2="13" y2="17" />
                                        </svg>
                                    @elseif ($item['icon'] === 'users')
                                        <svg class="h-4 w-4 shrink-0 {{ $item['active'] ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        </svg>
                                    @elseif ($item['icon'] === 'clipboard')
                                        <svg class="h-4 w-4 shrink-0 {{ $item['active'] ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="8" y="2" width="8" height="4" rx="1" />
                                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                            <path d="M9 12h6" />
                                            <path d="M9 16h6" />
                                        </svg>
                                    @elseif ($item['icon'] === 'monitor')
                                        <svg class="h-4 w-4 shrink-0 {{ $item['active'] ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="2" y="3" width="20" height="14" rx="2" />
                                            <line x1="8" y1="21" x2="16" y2="21" />
                                            <line x1="12" y1="17" x2="12" y2="21" />
                                        </svg>
                                    @else
                                        <svg class="h-4 w-4 shrink-0 {{ $item['active'] ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                            <polyline points="12 7 12 12 15.5 14" />
                                        </svg>
                                    @endif

                                    <span class="flex-1">{{ $item['label'] }}</span>

                                    @if ($item['active'])
                                        <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-slate-200/80 p-3.5">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/80 p-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-xs font-bold text-blue-800">
                            {{ $userInitials }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                            <p class="truncate text-[11px] text-slate-500">{{ auth()->user()->identity_number ?? auth()->user()->email }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-2.5">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Konten Utama -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 border-b border-blue-800 bg-blue-700 px-4 py-3.5 text-white sm:px-7">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="rounded-lg bg-white px-2 py-1 text-xs font-bold text-blue-700 lg:hidden">EV</span>
                        <h1 class="text-base font-semibold tracking-tight text-white sm:text-lg">{{ $title }}</h1>
                        @if (config('examvision.demo_mode'))
                            <x-demo-badge label="TAHAP 1 · DEMO" />
                        @endif
                    </div>

                    <div class="flex w-full flex-wrap items-center gap-1.5 lg:hidden">
                        @foreach ($flatNavItems as $item)
                            <a href="{{ route($item['route']) }}"
                               class="rounded-lg px-2.5 py-1 text-xs font-semibold transition {{ $item['active'] ? 'bg-white text-blue-700' : 'text-blue-50 hover:bg-white/10 hover:text-white' }}">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-white/30 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-white/10">
                                Keluar
                            </button>
                        </form>
                    </div>

                    <div class="hidden items-center gap-2.5 lg:flex">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-xs font-semibold text-white">
                            {{ $userInitials }}
                        </div>
                        <div class="max-w-44">
                            <p class="truncate text-xs font-semibold text-white">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-blue-100">Guru</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-5 sm:px-7 sm:py-6">
                <div class="mx-auto max-w-[1400px]">
                    @if (session('status'))
                        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 sm:text-sm">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900 sm:text-sm">
                            {{ session('warning') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 sm:text-sm">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</x-layouts::app>
