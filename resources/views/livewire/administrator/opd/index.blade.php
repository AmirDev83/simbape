<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Organisasi Perangkat Daerah (OPD)</h2>
            <p class="page-subtitle">Data master OPD -- sumber dari sinkronisasi apisimak (menu Integrasi apisimak); hanya status yang bisa diubah di sini. Koreksi No. Telepon/Alamat lewat Persediaan &raquo; Kop Surat Instansi.</p>
        </div>
    </div>

    <div class="card-simbape">
        <div class="mb-5 flex items-center justify-between">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.500ms="search" type="text" class="form-input pl-10" placeholder="Cari OPD...">
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Kode</th>
                        <th>Nama OPD</th>
                        <th>Kontak & Alamat</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($opds as $index => $opd)
                        <tr>
                            <td class="text-center">{{ $opds->firstItem() + $index }}</td>
                            <td class="font-medium text-slate-800">{{ $opd->kode }}</td>
                            <td class="text-slate-800">{{ $opd->nama }}</td>
                            <td>
                                <div class="text-sm text-slate-600 flex items-center gap-2 mb-1">
                                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                    {{ $opd->telepon ?: '-' }}
                                </div>
                                <div class="text-xs text-slate-500 truncate max-w-xs" title="{{ $opd->alamat }}">
                                    {{ $opd->alamat ?: 'Alamat tidak tersedia' }}
                                </div>
                            </td>
                            <td class="text-center">
                                @if($this->bolehUbahStatus())
                                    <button type="button" @click="konfirmasi(@js($opd->status_aktif ? 'Nonaktifkan ' . $opd->nama . '? OPD ini tidak akan muncul lagi di pilihan OPD.' : 'Aktifkan kembali ' . $opd->nama . '?'), @js($opd->status_aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'), 'Batal').then(ok => ok && $wire.call('ubahStatus', {{ $opd->id }}))" class="{{ $opd->status_aktif ? 'badge-success' : 'badge-danger' }} cursor-pointer hover:opacity-75" title="Klik untuk {{ $opd->status_aktif ? 'menonaktifkan' : 'mengaktifkan' }}">{{ $opd->status_aktif ? 'Aktif' : 'Nonaktif' }}</button>
                                @else
                                    <span class="{{ $opd->status_aktif ? 'badge-success' : 'badge-danger' }}">{{ $opd->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-8 text-slate-500">
                                Tidak ada data OPD ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $opds->links() }}
        </div>
    </div>
</div>
