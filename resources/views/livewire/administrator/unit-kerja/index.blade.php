<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Unit Kerja</h2>
            <p class="page-subtitle">Data Unit Kerja -- sumber dari sinkronisasi apisimak (menu Integrasi apisimak), read-only.</p>
        </div>
    </div>

    <div class="card-simbape">
        <div class="mb-5 flex flex-col sm:flex-row items-center gap-4 justify-between">
            <div class="relative w-full sm:max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.500ms="search" type="text" class="form-input pl-10" placeholder="Cari unit kerja...">
            </div>
            <div class="w-full sm:w-auto">
                <select wire:model.live="filterOpd" class="form-input">
                    <option value="">Semua OPD</option>
                    @foreach($opds as $opd)
                        <option value="{{ $opd->id }}">{{ $opd->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Nama Unit Kerja</th>
                        <th>Kode</th>
                        <th>OPD Induk</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($unitKerjas as $index => $uk)
                        <tr>
                            <td class="text-center">{{ $unitKerjas->firstItem() + $index }}</td>
                            <td class="text-slate-800 font-medium">{{ $uk->nama }}</td>
                            <td class="font-mono text-sm text-slate-600">{{ $uk->kode }}</td>
                            <td>
                                <div class="text-sm text-slate-600 font-medium">{{ $uk->nama_opd }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $uk->kode_opd }}</div>
                            </td>
                            <td class="text-center">
                                @if($uk->status_aktif)
                                    <span class="badge-success">Aktif</span>
                                @else
                                    <span class="badge-danger">Nonaktif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-8 text-slate-500">Tidak ada data unit kerja ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-paginasi :paginator="$unitKerjas" satuan="unit kerja" />
    </div>
</div>
