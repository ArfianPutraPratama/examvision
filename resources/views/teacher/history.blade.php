<x-layouts::teacher title="Riwayat Ujian &amp; Audit Akses">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <!-- Riwayat Attempt Selesai -->
        <section class="ev-card overflow-hidden xl:col-span-7">
            <div class="border-b border-slate-200/80 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Riwayat Pengerjaan Selesai</h2>
                <p class="mt-0.5 text-xs text-slate-500">Daftar peserta yang telah mengumpulkan atau menyelesaikan sesi ujian.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Siswa</th>
                            <th class="px-4 py-3">Ujian</th>
                            <th class="px-4 py-3">Terjawab</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Waktu Kumpul</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($completedAttempts as $attempt)
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $attempt->user?->name }}</p>
                                    <p class="text-xs text-slate-500">NIS {{ $attempt->user?->identity_number }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <span class="ev-code-chip">{{ $attempt->exam?->code }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-xs font-semibold text-slate-700">
                                    {{ $attempt->answered_count }} soal
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <x-status-pill variant="online" :label="$attempt->status === 'expired' ? 'Waktu Habis' : 'Dikumpulkan'" />
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs text-slate-500">
                                    {{ $attempt->submitted_at?->format('d/m/Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">
                                    Belum ada riwayat ujian selesai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Audit Log Akses Guru -->
        <section class="ev-card overflow-hidden xl:col-span-5">
            <div class="border-b border-slate-200/80 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Audit Log Akses Guru</h2>
                <p class="mt-0.5 text-xs text-slate-500">Catatan akses dashboard, fokus peserta, dan pengelolaan ujian.</p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($auditLogs as $log)
                    <div class="px-5 py-3 text-xs transition hover:bg-slate-50/60">
                        <div class="flex items-center justify-between gap-2">
                            <span class="ev-code-chip">{{ $log->action }}</span>
                            <span class="font-mono text-[11px] text-slate-500">{{ $log->accessed_at?->format('d/m H:i:s') }}</span>
                        </div>
                        <p class="mt-1.5 text-slate-600">
                            @if ($log->exam)
                                Ujian: <strong class="text-slate-800">{{ $log->exam->code }}</strong>
                            @endif
                            @if ($log->attempt?->user)
                                · Peserta: <strong class="text-slate-800">{{ $log->attempt->user->name }}</strong>
                            @endif
                        </p>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center text-sm text-slate-500">
                        Belum ada aktivitas audit log.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts::teacher>
