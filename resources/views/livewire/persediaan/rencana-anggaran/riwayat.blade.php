<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="min-w-0">
            <h2 class="text-lg font-bold text-white leading-tight">Import RKA</h2>
            <p class="text-xs text-white/75 leading-tight">Unggah file Excel SIPD dan lihat riwayatnya</p>
        </div>
        <button wire:click="$dispatch('buka-import')" class="rounded-lg bg-white text-primary hover:bg-white/90 text-sm font-semibold px-3.5 py-2 shadow-sm">Import Excel</button>
    </div>

    <div class="card-simbape">
        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pelaku</th>
                        <th>File</th>
                        <th>Tahun</th>
                        <th class="text-right">RKA Dibuat / Dilewati</th>
                        <th class="text-right">Total Pagu</th>
                        <th>Ditolak</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftar as $r)
                        @php $ditolak = json_decode($r->ditolak ?? '[]', true) ?: []; @endphp
                        <tr wire:key="riwayat-{{ $r->id }}" class="align-top">
                            <td class="text-xs text-slate-700 whitespace-nowrap">{{ \Carbon\Carbon::parse($r->created_at)->translatedFormat('d M Y, H:i') }}</td>
                            <td class="text-xs text-slate-700">{{ $r->nama_pegawai ?? $r->username ?? '-' }}</td>
                            <td class="text-xs text-slate-700">
                                @if($r->path_file)
                                    <button wire:click="unduh({{ $r->id }})" class="text-primary hover:underline text-left break-all">{{ $r->nama_file }}</button>
                                @else
                                    <span class="text-slate-500 italic">{{ $r->keterangan ?? $r->nama_file ?? '-' }}</span>
                                @endif
                            </td>
                            <td class="text-xs text-slate-700">{{ $r->tahun_anggaran }}</td>
                            <td class="text-right font-mono text-slate-800">{{ number_format($r->rka_dibuat, 0, ',', '.') }} / {{ number_format($r->rka_dilewati, 0, ',', '.') }}</td>
                            <td class="text-right font-mono text-slate-800 whitespace-nowrap">Rp {{ number_format($r->total_pagu, 0, ',', '.') }}</td>
                            <td class="text-xs text-slate-700">
                                @if($ditolak)
                                    <details>
                                        <summary class="cursor-pointer text-red-600">{{ count($ditolak) }} OPD/UPT</summary>
                                        <ul class="mt-1 list-disc pl-4 space-y-0.5">
                                            @foreach($ditolak as $t)
                                                <li>{{ $t['alasan'] }} ({{ $t['baris'] }} baris)</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-500 text-sm py-8">Belum ada riwayat import.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($daftar->hasPages())
            <div class="mt-3">{{ $daftar->links() }}</div>
        @endif
    </div>

    <livewire:persediaan.rencana-anggaran.import-rka />
</div>
