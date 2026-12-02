<div class="space-y-6">
    <!-- Header Ringkas Tanpa Kotak Berlebih -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold tracking-tight text-slate-900">Data Siswa &amp; Kelas</h2>
            <p class="mt-0.5 text-xs text-slate-500">
                Kelola akun siswa, pembagian kelas, serta daftar nomor kursi/PC sebelum ditugaskan di menu <strong class="font-semibold text-slate-700">Peserta</strong>.
            </p>
        </div>

        <a href="{{ route('teacher.participants.index') }}" class="ev-btn-primary">
            Tugaskan ke Ujian (Peserta) &rarr;
        </a>
    </div>

    @if ($statusMessage)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ $statusMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    <!-- Panel Atas Seimbang: Form Siswa Baru + Tab Kelas & Kursi -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <!-- Daftarkan Siswa Baru -->
        <section class="ev-card p-5 sm:p-6 lg:col-span-7">
            <div class="border-b border-slate-100 pb-3.5">
                <h3 class="text-sm font-bold text-slate-900">Daftarkan Siswa Baru</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    Akun siswa memakai NIS dan PIN untuk login ujian sesuai kelas atau penugasannya.
                </p>
            </div>

            <form wire:submit="registerStudent" class="mt-4 space-y-3.5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Nama Lengkap Siswa</label>
                        <input wire:model="studentName" type="text" required placeholder="Contoh: Siti Nurhaliza"
                               class="ev-input mt-1">
                        @error('studentName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">NIS / Identitas Siswa</label>
                        <input wire:model="identityNumber" type="text" required placeholder="Contoh: 2026011"
                               class="ev-input mt-1">
                        @error('identityNumber') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700">PIN / Password</label>
                        <input wire:model="pin" type="text" required placeholder="Min. 4 karakter"
                               class="ev-input mt-1">
                        @error('pin') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">Nama Kelas</label>
                        <input wire:model="className"
                               type="text"
                               list="directory-classes-datalist"
                               placeholder="Pilih / ketik baru"
                               class="ev-input mt-1">
                        <datalist id="directory-classes-datalist">
                            @foreach ($classes as $class)
                                <option value="{{ $class->name }}"></option>
                            @endforeach
                        </datalist>
                        @error('className') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700">No. Kursi / PC</label>
                        <select wire:model="seatNumber" class="ev-input mt-1">
                            <option value="">-- Pilih Kursi --</option>
                            @foreach ($seats as $seat)
                                <option value="{{ $seat->seat_number }}">{{ $seat->seat_number }}</option>
                            @endforeach
                        </select>
                        @error('seatNumber') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700">Email Siswa <span class="text-slate-400">(opsional — otomatis jika kosong)</span></label>
                        <input wire:model="email" type="email" placeholder="Kosongkan bila tidak diperlukan"
                               class="ev-input mt-1">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <button type="submit" class="ev-btn-primary w-full py-2.5">
                            + Daftarkan Siswa
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <!-- Panel Kanan Ringkas: Tab Kelola Kelas & Kursi -->
        <section class="ev-card flex flex-col p-5 sm:p-6 lg:col-span-5"
                 x-data="{ setupTab: @if ($errors->has('newSeatNumber')) 'seats' @else 'classes' @endif }">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Kelola Kelas &amp; Kursi</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Tambah kelas atau nomor kursi lab secara terpisah.</p>
                </div>

                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100/80 p-0.5 text-xs">
                    <button type="button"
                            @click="setupTab = 'classes'"
                            :class="setupTab === 'classes' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="rounded-md px-2.5 py-1 font-semibold transition">
                        Kelas ({{ $classes->count() }})
                    </button>
                    <button type="button"
                            @click="setupTab = 'seats'"
                            :class="setupTab === 'seats' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="rounded-md px-2.5 py-1 font-semibold transition">
                        Kursi ({{ $seats->count() }})
                    </button>
                </div>
            </div>

            <!-- Tab: Kelas -->
            <div x-show="setupTab === 'classes'" class="mt-4 flex flex-1 flex-col justify-between space-y-4">
                <div>
                    <form wire:submit="createClass" class="grid grid-cols-1 items-end gap-2 sm:grid-cols-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700">Nama Kelas</label>
                            <input wire:model="newClassName" type="text" required placeholder="XII IPA 2"
                                   class="ev-input-sm mt-1 w-full">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700">Kode (Opsional)</label>
                            <input wire:model="newClassCode" type="text" placeholder="Otomatis"
                                   class="ev-input-sm mt-1 w-full uppercase">
                        </div>
                        <button type="submit" class="ev-btn-secondary py-1.5">
                            + Buat Kelas
                        </button>
                    </form>
                    @error('newClassName') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    @error('newClassCode') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="border-t border-slate-100 pt-3.5">
                    <div class="flex items-center justify-between">
                        <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Filter Cepat per Kelas</h4>
                        @if ($filterClassId)
                            <button type="button" wire:click="toggleClassFilter(null)" class="text-[11px] font-semibold text-blue-700 hover:text-blue-800">
                                Tampilkan semua
                            </button>
                        @endif
                    </div>

                    @if ($classes->isNotEmpty())
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            @foreach ($classes as $class)
                                <button type="button"
                                        wire:click="toggleClassFilter({{ $class->id }})"
                                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium transition {{ $filterClassId === $class->id ? 'border-blue-700 bg-blue-700 text-white' : 'border-slate-200 bg-slate-50/70 text-slate-700 hover:border-blue-300 hover:bg-blue-50/50' }}">
                                    <span>{{ $class->name }}</span>
                                    <span class="rounded px-1.5 py-0.2 text-[10px] font-semibold {{ $filterClassId === $class->id ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-600' }}">
                                        {{ $class->students_count }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-xs text-slate-400">Belum ada kelas terdaftar.</p>
                    @endif
                </div>
            </div>

            <!-- Tab: Kursi / PC -->
            <div x-show="setupTab === 'seats'" x-cloak class="mt-4 flex flex-1 flex-col justify-between space-y-4">
                <div>
                    <form wire:submit="createSeat" class="flex items-end gap-2">
                        <div class="min-w-0 flex-1">
                            <label class="block text-[11px] font-medium text-slate-700">Nomor Kursi / PC</label>
                            <input wire:model="newSeatNumber" type="text" required placeholder="Contoh: PC-11"
                                   class="ev-input-sm mt-1 w-full uppercase">
                        </div>
                        <button type="submit" class="ev-btn-secondary shrink-0 py-1.5">
                            + Tambah Kursi
                        </button>
                    </form>
                    @error('newSeatNumber') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="border-t border-slate-100 pt-3.5">
                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Daftar Kursi Tersedia ({{ $seats->count() }})</h4>
                    @if ($seats->isNotEmpty())
                        <div class="mt-2.5 flex max-h-32 flex-wrap gap-1.5 overflow-y-auto pr-1">
                            @foreach ($seats as $seat)
                                @php
                                    $inUse = $seatUsage->get($seat->seat_number, 0) > 0;
                                @endphp
                                <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1 text-xs font-medium text-slate-700">
                                    <span>{{ $seat->seat_number }}</span>
                                    @if (! $inUse)
                                        <button type="button"
                                                wire:click="deleteSeat({{ $seat->id }})"
                                                wire:confirm="Hapus nomor kursi {{ $seat->seat_number }}?"
                                                class="ml-0.5 text-slate-400 transition hover:text-rose-600"
                                                title="Hapus kursi">&times;</button>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-xs text-slate-400">Belum ada nomor kursi. Tambahkan di atas terlebih dahulu.</p>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <!-- Tabel Daftar Siswa (Minimalis & Rapi: 5 Kolom) -->
    <div class="ev-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 px-5 py-4 sm:px-6">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Daftar Siswa Terdaftar ({{ $students->total() }})</h3>
                <p class="text-xs text-slate-500">Daftar akun siswa aktif yang siap ditugaskan ke kelas maupun ujian.</p>
            </div>

            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <div class="relative w-full sm:w-auto">
                    <svg class="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input wire:model.live.debounce.250ms="search"
                           type="search"
                           placeholder="Cari nama atau NIS..."
                           class="ev-input-sm w-full pl-8 sm:w-56">
                </div>

                <select wire:model.live="filterClassId"
                        aria-label="Filter Kelas"
                        class="ev-input-sm w-full min-w-0 font-medium text-slate-700 sm:w-auto sm:max-w-48">
                    <option value="">Semua Kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="perPage"
                        aria-label="Jumlah siswa per halaman"
                        class="ev-input-sm w-full min-w-0 font-medium text-slate-700 sm:w-auto">
                    <option value="10">10 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/70 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-6 py-3">Siswa &amp; NIS</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Kursi / PC</th>
                        <th class="px-4 py-3">PIN Login</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $student)
                        @php
                            $seat = $student->classes->first()?->pivot?->seat_number;
                            $canManage = $student->canTeacherManagePin(auth()->user());
                            $readablePin = $canManage ? $student->getReadableStudentPin() : null;
                            $initials = collect(explode(' ', trim($student->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->join('') ?: 'SW';
                        @endphp
                        <tr wire:key="student-row-{{ $student->id }}" class="transition hover:bg-slate-50/80">
                            <td class="px-6 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold {{ $student->is_demo ? 'bg-slate-100 text-slate-600' : 'bg-blue-50 text-blue-700' }}">
                                        {{ $initials }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="truncate text-[13px] font-semibold text-slate-900">{{ $student->name }}</span>
                                            @if ($student->is_demo)
                                                <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[9px] font-semibold tracking-wider text-amber-700 uppercase">DEMO</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 truncate text-[11px] text-slate-500">
                                            NIS {{ $student->identity_number }} · <span class="text-slate-400">{{ $student->email }}</span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                @if ($student->classes->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($student->classes as $memberClass)
                                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                                {{ $memberClass->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                @if ($seat)
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700">{{ $seat }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                @if (! $canManage)
                                    <span class="text-slate-400">—</span>
                                @elseif ($readablePin !== null)
                                    <code class="rounded-md bg-blue-50/70 px-2 py-0.5 font-mono text-xs font-semibold text-blue-900">{{ $readablePin }}</code>
                                @else
                                    <span class="text-[11px] font-medium text-amber-700">Belum tercatat</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @if ($canManage)
                                        <button type="button"
                                                wire:click="editStudent({{ $student->id }})"
                                                title="Edit data siswa"
                                                aria-label="Edit {{ $student->name }}"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-blue-50 hover:text-blue-700">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z" />
                                            </svg>
                                        </button>
                                    @endif

                                    @if (! $student->is_demo && $student->exam_attempts_count === 0)
                                        <button type="button"
                                                wire:click="deleteStudent({{ $student->id }})"
                                                wire:confirm="Hapus akun siswa {{ $student->name }} ({{ $student->identity_number }})?"
                                                title="Hapus siswa"
                                                aria-label="Hapus {{ $student->name }}"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18" />
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                            </svg>
                                        </button>
                                    @endif

                                    @if (! $canManage && ($student->is_demo || $student->exam_attempts_count > 0))
                                        <span class="text-xs text-slate-300">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">
                                Belum ada siswa yang cocok dengan pencarian/filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="border-t border-slate-200/80 bg-slate-50/50 px-5 py-3 sm:px-6">
                {{ $students->links() }}
            </div>
        @elseif ($students->total() > 0)
            <div class="border-t border-slate-100 px-5 py-2.5 text-xs text-slate-500 sm:px-6">
                Menampilkan {{ $students->count() }} dari {{ $students->total() }} siswa.
            </div>
        @endif
    </div>

    @if ($editingStudentId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             role="dialog"
             aria-modal="true"
             aria-labelledby="edit-student-modal-title">
            <div class="w-full max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h3 id="edit-student-modal-title" class="text-base font-bold text-slate-900">Edit Data Siswa</h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Perbarui identitas, kelas, nomor kursi/PC, atau PIN login siswa.
                        </p>
                    </div>
                    <button type="button"
                            wire:click="cancelEditStudent"
                            class="ev-btn-secondary py-1">
                        Tutup
                    </button>
                </div>

                <form wire:submit="updateStudent" class="mt-4 space-y-3.5">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Nama Lengkap Siswa</label>
                            <input wire:model="editStudentName" type="text" required class="ev-input mt-1">
                            @error('editStudentName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">NIS / Identitas Siswa</label>
                            <input wire:model="editIdentityNumber" type="text" required class="ev-input mt-1">
                            @error('editIdentityNumber') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700">PIN / Password</label>
                            <input wire:model="editPin" type="text" placeholder="Min. 4 karakter (opsional)" class="ev-input mt-1">
                            @error('editPin') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Nama Kelas</label>
                            <input wire:model="editClassName"
                                   type="text"
                                   list="directory-classes-datalist"
                                   placeholder="Pilih / ketik baru"
                                   class="ev-input mt-1">
                            @error('editClassName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">No. Kursi / PC</label>
                            <select wire:model="editSeatNumber" class="ev-input mt-1">
                                <option value="">-- Pilih Kursi --</option>
                                @if ($editSeatNumber !== '' && ! $seats->contains('seat_number', $editSeatNumber))
                                    <option value="{{ $editSeatNumber }}">{{ $editSeatNumber }}</option>
                                @endif
                                @foreach ($seats as $seat)
                                    <option value="{{ $seat->seat_number }}">{{ $seat->seat_number }}</option>
                                @endforeach
                            </select>
                            @error('editSeatNumber') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700">Email Siswa <span class="text-slate-400">(opsional — otomatis jika kosong)</span></label>
                        <input wire:model="editEmail" type="email" class="ev-input mt-1">
                        @error('editEmail') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" wire:click="cancelEditStudent" class="ev-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" class="ev-btn-primary">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
