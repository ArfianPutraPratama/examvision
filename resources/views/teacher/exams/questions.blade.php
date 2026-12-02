<x-layouts::teacher :title="'Kelola Soal — ' . $exam->code">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('teacher.exams.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                &larr; Kembali ke Manajemen Ujian
            </a>

            @if (! $exam->isPublished())
                <form method="POST" action="{{ route('teacher.exams.publish', $exam) }}">
                    @csrf
                    <button type="submit"
                            class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                        Publikasikan Ujian Ini
                    </button>
                </form>
            @endif
        </div>

        <livewire:teacher.exam-questions-manager :exam="$exam" />
    </div>
</x-layouts::teacher>
