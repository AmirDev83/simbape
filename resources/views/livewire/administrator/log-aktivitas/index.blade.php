<div>
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Log Aktivitas</h2>
            <p class="page-subtitle">Riwayat audit trail seluruh aktivitas pengguna dalam sistem.</p>
        </div>
        <button @click="confirmHapus('Hapus SEMUA log aktivitas? Tindakan ini tidak dapat dibatalkan.').then(ok => ok && $wire.call('hapusSemua'))" class="flex items-center gap-2 px-4 py-2 rounded-lg border border-red-500/30 text-red-400 hover:bg-red-500/10 transition-colors text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
            Hapus Semua Log
        </button>
    </div>


    <div class="card-simbape">
        <div class="mb-5 flex flex-col sm:flex-row gap-4">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.500ms="search" type="text" class="form-input pl-10" placeholder="Cari pengguna, modul, keterangan...">
            </div>
            <select wire:model.live="filterAksi" class="form-input sm:w-40">
                <option value="">Semua Aksi</option>
                <option value="masuk">Masuk</option>
                <option value="keluar">Keluar</option>
                <option value="tambah">Tambah</option>
                <option value="ubah">Ubah</option>
                <option value="hapus">Hapus</option>
                <option value="lihat">Lihat</option>
                <option value="ekspor">Ekspor</option>
                <option value="verifikasi">Verifikasi</option>
                <option value="unggah">Unggah</option>
                <option value="unduh">Unduh</option>
                <option value="sinkronisasi">Sinkronisasi</option>
            </select>
            <input type="date" wire:model.live="filterTanggal" class="form-input sm:w-44">
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full text-sm">
                <thead>
                    <tr>
                        <th class="w-40">Waktu</th>
                        <th>Pengguna</th>
                        <th class="text-center w-24">Aksi</th>
                        <th>Modul / Menu</th>
                        <th>Keterangan</th>
                        <th class="w-28">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr wire:click="bukaDetail({{ $log->id }})" class="cursor-pointer hover:bg-black/5 transition-colors" title="Klik untuk lihat detail">
                            <td class="text-slate-500 text-xs whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') }}
                            </td>
                            <td>
                                <div class="text-slate-800 text-xs font-medium">{{ $log->nama_pengguna ?? 'Sistem' }}</div>
                                @if($log->opd_pengguna)
                                    <div class="text-slate-500 text-[11px] truncate max-w-[120px]" title="{{ $log->opd_pengguna }}">{{ $log->opd_pengguna }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                @php
                                    $badgeColor = match($log->aksi) {
                                        'masuk'     => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
                                        'keluar'    => 'bg-slate-500/10 text-slate-500 border-slate-500/20',
                                        'tambah'    => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
                                        'ubah'      => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
                                        'hapus'     => 'bg-red-500/10 text-red-400 border-red-500/20',
                                        'ekspor'    => 'bg-violet-500/10 text-violet-400 border-violet-500/20',
                                        'verifikasi'=> 'bg-teal-500/10 text-teal-400 border-teal-500/20',
                                        'unggah', 'unduh' => 'bg-cyan-500/10 text-cyan-400 border-cyan-500/20',
                                        'sinkronisasi' => 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20',
                                        default     => 'bg-slate-500/10 text-slate-500 border-slate-500/20',
                                    };
                                @endphp
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-medium border {{ $badgeColor }}">
                                    {{ ucfirst($log->aksi) }}
                                </span>
                            </td>
                            <td>
                                <div class="text-slate-600 text-xs">{{ $log->modul ?? '-' }}</div>
                                <div class="text-slate-500 text-[11px]">{{ $log->menu ?? '' }}</div>
                            </td>
                            <td class="text-slate-500 text-xs max-w-xs truncate" title="{{ $log->keterangan }}">
                                {{ $log->keterangan ?? '-' }}
                                @if($log->nilai_lama || $log->nilai_baru)
                                    <span class="inline-flex items-center gap-0.5 ml-1 text-primary text-[10px] font-medium">● detail</span>
                                @endif
                            </td>
                            <td class="text-slate-500 text-[11px] font-mono">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-slate-500">
                                <svg class="w-10 h-10 text-slate-600 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                Belum ada data log aktivitas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-paginasi :paginator="$logs" satuan="aktivitas" />
    </div>

    {{-- Modal Detail Log --}}
    <div x-data="{ show: @entangle('detailModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-2xl my-auto animate-fade-in">
            <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-800">Detail Log Aktivitas</h3>
                <button type="button" @click="show = false; $wire.closeDetailModal()" class="text-slate-500 hover:text-slate-800 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            @if($detailLog)
                <div class="p-6 space-y-4">
                    <div class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-xs text-slate-600">
                        <p>Waktu: <span class="font-medium text-slate-800">{{ \Carbon\Carbon::parse($detailLog->created_at)->format('d/m/Y H:i:s') }}</span></p>
                        <p>Pengguna: <span class="font-medium text-slate-800">{{ $detailLog->nama_pengguna ?? 'Sistem' }}</span> {{ $detailLog->nip_pengguna ? "({$detailLog->nip_pengguna})" : '' }}</p>
                        <p>OPD/Unit: <span class="font-medium text-slate-800">{{ $detailLog->opd_pengguna ?? '-' }}{{ $detailLog->unit_pengguna ? ' — '.$detailLog->unit_pengguna : '' }}</span></p>
                        <p>IP Address: <span class="font-mono text-slate-800">{{ $detailLog->ip_address ?? '-' }}</span></p>
                        <p>Modul/Menu: <span class="font-medium text-slate-800">{{ $detailLog->modul ?? '-' }} / {{ $detailLog->menu ?? '-' }}</span></p>
                        <p>Entitas: <span class="font-medium text-slate-800">{{ $detailLog->tipe_model ?? '-' }} #{{ $detailLog->id_model ?? '-' }}</span></p>
                    </div>

                    <div class="p-3 rounded-lg bg-slate-50 border border-bg-elevated text-sm text-slate-700">
                        {{ $detailLog->keterangan ?? '-' }}
                    </div>

                    @if($kunciGabungan->isNotEmpty())
                        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                            <table class="table-simbape w-full text-sm">
                                <thead>
                                    <tr>
                                        <th>Field</th>
                                        <th>Sebelum</th>
                                        <th>Sesudah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($kunciGabungan as $kunci)
                                        @php
                                            $lama = $nilaiLama[$kunci] ?? null;
                                            $baru = $nilaiBaru[$kunci] ?? null;
                                            $berubah = $lama !== null && $baru !== null && $lama != $baru;
                                        @endphp
                                        <tr>
                                            <td class="text-slate-600 text-xs font-medium">{{ $kunci }}</td>
                                            <td class="text-xs {{ $berubah ? 'text-red-500 line-through' : 'text-slate-700' }}">{{ $lama ?? '-' }}</td>
                                            <td class="text-xs {{ $berubah ? 'text-emerald-600 font-semibold' : 'text-slate-700' }}">{{ $baru ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-xs text-slate-500 italic">Tidak ada detail nilai sebelum/sesudah untuk aksi ini.</p>
                    @endif
                </div>
            @endif

            <div class="px-6 py-4 border-t border-bg-elevated flex justify-end bg-slate-50 rounded-b-xl">
                <button type="button" @click="show = false; $wire.closeDetailModal()" class="btn-ghost">Tutup</button>
            </div>
        </div>
    </div>
</div>
