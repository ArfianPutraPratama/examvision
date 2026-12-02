<div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <!-- Form Tambah Soal -->
    <section class="ev-card p-6 xl:col-span-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-bold text-slate-900">Tambah Soal Pilihan Ganda</h2>
            @if ($exam->is_demo)
                <x-demo-badge />
            @endif
        </div>
        <p class="mt-1 text-xs text-slate-500">{{ $exam->title }} (<span class="font-semibold text-slate-700">{{ $exam->code }}</span>)</p>

        @if ($statusMessage)
            <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
                {{ $statusMessage }}
            </div>
        @endif

        <form wire:submit="addQuestion" class="mt-5 space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700">Pertanyaan</label>
                <textarea wire:model="prompt" rows="3" required
                          placeholder="Tulis teks pertanyaan di sini..."
                          class="ev-input mt-1"></textarea>
                @error('prompt') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Bobot Poin</label>
                    <input wire:model="points" type="number" min="1" max="100" required
                           class="ev-input mt-1">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Kunci Jawaban</label>
                    <select wire:model="correctLabel" class="ev-input mt-1">
                        <option value="A">Pilihan A</option>
                        <option value="B">Pilihan B</option>
                        <option value="C">Pilihan C</option>
                        <option value="D">Pilihan D</option>
                    </select>
                </div>
            </div>

            @foreach (['A' => 'optionA', 'B' => 'optionB', 'C' => 'optionC', 'D' => 'optionD'] as $label => $prop)
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Pilihan {{ $label }}</label>
                    <input wire:model="{{ $prop }}" type="text" required
                           placeholder="Jawaban {{ $label }}"
                           class="ev-input mt-1">
                    @error($prop) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <button type="submit" class="ev-btn-primary w-full py-2.5 text-sm">
                + Simpan Soal Baru
            </button>
        </form>
    </section>

    <!-- Daftar Soal -->
    <section class="ev-card p-6 xl:col-span-7">
        <div class="flex items-center justify-between border-b border-slate-200/80 pb-4">
            <h2 class="text-base font-bold text-slate-900">Daftar Butir Soal ({{ $questions->count() }})</h2>
        </div>

        <div class="mt-4 space-y-4">
            @forelse ($questions as $question)
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="rounded-md bg-blue-700 px-2.5 py-0.5 text-xs font-semibold text-white">No. {{ $question->sort_order }}</span>
                            <span class="text-xs font-medium text-slate-500">{{ $question->points }} poin</span>
                        </div>
                        <button type="button"
                                wire:click="deleteQuestion({{ $question->id }})"
                                wire:confirm="Hapus soal nomor {{ $question->sort_order }}?"
                                class="text-xs font-semibold text-rose-600 hover:text-rose-800">
                            Hapus
                        </button>
                    </div>

                    <p class="mt-2.5 text-sm font-medium leading-relaxed text-slate-900">{{ $question->prompt }}</p>

                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach ($question->options as $option)
                            <div class="flex items-center gap-2 rounded-lg border px-3 py-2 text-xs {{ $option->is_correct ? 'border-emerald-300 bg-emerald-50 font-semibold text-emerald-900' : 'border-slate-200 bg-white text-slate-700' }}">
                                <span class="font-bold">{{ $option->label }}.</span>
                                <span>{{ $option->option_text }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                    Belum ada soal pada ujian ini. Tambahkan soal melalui formulir di sebelah kiri.
                </div>
            @endforelse
        </div>
    </section>
</div>
