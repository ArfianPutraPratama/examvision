<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-1 items-center justify-between sm:hidden">
                @if ($paginator->onFirstPage())
                    <span class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400">
                        Sebelumnya
                    </span>
                @else
                    <button type="button"
                            wire:click="previousPage('{{ $paginator->getPageName() }}')"
                            wire:loading.attr="disabled"
                            class="ev-btn-secondary py-1.5">
                        Sebelumnya
                    </button>
                @endif

                <span class="text-xs text-slate-600">
                    Hal {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                </span>

                @if ($paginator->hasMorePages())
                    <button type="button"
                            wire:click="nextPage('{{ $paginator->getPageName() }}')"
                            wire:loading.attr="disabled"
                            class="ev-btn-secondary py-1.5">
                        Berikutnya
                    </button>
                @else
                    <span class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400">
                        Berikutnya
                    </span>
                @endif
            </div>

            <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-semibold text-slate-800">{{ $paginator->firstItem() }}</span>&ndash;<span class="font-semibold text-slate-800">{{ $paginator->lastItem() }}</span>
                    dari <span class="font-semibold text-slate-800">{{ $paginator->total() }}</span> siswa
                </p>

                <div class="inline-flex items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" class="rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400">
                            &laquo;
                        </span>
                    @else
                        <button type="button"
                                wire:click="previousPage('{{ $paginator->getPageName() }}')"
                                aria-label="Halaman sebelumnya"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                            &laquo;
                        </button>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="px-2 py-1 text-xs font-semibold text-slate-400">{{ $element }}</span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                    @if ($page == $paginator->currentPage())
                                        <span aria-current="page"
                                              class="inline-flex min-w-8 items-center justify-center rounded-lg bg-blue-700 px-2.5 py-1.5 text-xs font-semibold text-white shadow-xs">
                                            {{ $page }}
                                        </span>
                                    @else
                                        <button type="button"
                                                wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                                aria-label="Ke halaman {{ $page }}"
                                                class="inline-flex min-w-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                                            {{ $page }}
                                        </button>
                                    @endif
                                </span>
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <button type="button"
                                wire:click="nextPage('{{ $paginator->getPageName() }}')"
                                aria-label="Halaman berikutnya"
                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                            &raquo;
                        </button>
                    @else
                        <span aria-disabled="true" class="rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400">
                            &raquo;
                        </span>
                    @endif
                </div>
            </div>
        </nav>
    @endif
</div>
