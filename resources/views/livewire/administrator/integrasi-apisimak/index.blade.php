<div>
    <div class="mb-6">
        <h2 class="page-title">Integrasi apisimak</h2>
        <p class="page-subtitle">Konfigurasi sumber data OPD/UPT (sinkron massal) dan Pegawai (pencarian per NIP) dari apisimak.</p>
    </div>

    @if ($syncResult)
        <div class="mb-4 p-4 rounded-lg bg-blue-500/10 border border-blue-500/20 text-blue-500 text-sm">{{ $syncResult }}</div>
    @endif

    <div class="card-simbape">
        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th>Entitas</th>
                        <th>Endpoint URL</th>
                        <th>Interval</th>
                        <th>Terakhir Sinkron</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-64">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($konfigList as $konfig)
                        <tr>
                            <td class="font-medium text-slate-800">{{ $konfig->nama }}</td>
                            <td class="font-mono text-xs text-slate-500">{{ $konfig->endpoint_url ?: '— belum diisi —' }}</td>
                            <td class="text-slate-600">{{ ucfirst($konfig->interval_sinkron) }}</td>
                            <td class="text-xs text-slate-500">
                                @if ($konfig->terakhir_sinkron_at)
                                    {{ $konfig->terakhir_sinkron_at->translatedFormat('d M Y, H:i') }}
                                    <span class="{{ $konfig->terakhir_sinkron_status === 'sukses' ? 'badge-success' : ($konfig->terakhir_sinkron_status === 'sebagian' ? 'badge-warning' : 'badge-danger') }}">
                                        {{ ucfirst($konfig->terakhir_sinkron_status) }}
                                    </span>
                                @else
                                    <span class="text-slate-400">Belum pernah</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($konfig->is_active)
                                    <span class="badge-success">Aktif</span>
                                @else
                                    <span class="badge-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-3 text-xs">
                                    @if($this->izinkan('boleh_ubah'))
                                        <button type="button" wire:click="bukaEdit({{ $konfig->id }})" class="font-medium text-primary hover:underline">Edit</button>
                                    @endif

                                    <button type="button" wire:click="tesKoneksi({{ $konfig->id }})" wire:loading.attr="disabled" wire:target="tesKoneksi({{ $konfig->id }})" class="inline-flex items-center gap-1.5 font-medium text-slate-600 hover:underline disabled:opacity-50">
                                        <x-spinner target="tesKoneksi({{ $konfig->id }})" class="w-3.5 h-3.5" />
                                        <span wire:loading.remove wire:target="tesKoneksi({{ $konfig->id }})">Tes Koneksi</span>
                                        <span wire:loading wire:target="tesKoneksi({{ $konfig->id }})">Menguji…</span>
                                    </button>

                                    @if ($konfig->entitas === 'opd_upt')
                                        <button type="button" @click="confirmHapus('Jalankan Sinkronisasi OPD & UPT sekarang? Proses ini memanggil apisimak langsung.').then(ok => ok && $wire.call('sinkronSekarang', {{ $konfig->id }}))" wire:loading.attr="disabled" wire:target="sinkronSekarang({{ $konfig->id }})" class="inline-flex items-center gap-1.5 font-medium text-primary hover:underline disabled:opacity-50">
                                            <x-spinner target="sinkronSekarang({{ $konfig->id }})" class="w-3.5 h-3.5" />
                                            <span wire:loading.remove wire:target="sinkronSekarang({{ $konfig->id }})">Sinkron Sekarang</span>
                                            <span wire:loading wire:target="sinkronSekarang({{ $konfig->id }})">Menyinkron…</span>
                                        </button>
                                    @else
                                        <span class="text-slate-400" title="Pegawai dicari per-NIP, bukan sinkron massal">Cari per-NIP</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-8 text-slate-500">Belum ada konfigurasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($testResult)
            <div class="mt-3 p-3 rounded-lg border border-bg-elevated text-sm text-slate-600">{{ $testResult }}</div>
        @endif
    </div>

    {{-- Modal Edit -- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari
         `@if($isModalOpen)`, pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Edit Konfigurasi</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form wire:submit="simpan">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Base URL / Endpoint</label>
                            <input type="text" wire:model="endpointUrl" class="form-input" placeholder="https://host-apisimak/api/v1/sync/opd-upt">
                            @error('endpointUrl') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="form-label">Token (Bearer)</label>
                            <div class="flex gap-2">
                                <input type="text" wire:model="kredensial" autocomplete="off" spellcheck="false" class="form-input font-mono text-sm">
                                <button type="button" wire:click="generateToken" class="btn-secondary whitespace-nowrap">Generate Acak</button>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Token tidak otomatis terkirim ke apisimak — salin nilai yang sama ke sisi server apisimak secara manual.</p>
                            @error('kredensial') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Interval Sinkron</label>
                                <select wire:model.live="intervalSinkron" class="form-input">
                                    <option value="manual">Manual</option>
                                    <option value="harian">Harian</option>
                                    <option value="mingguan">Mingguan</option>
                                    <option value="bulanan">Bulanan</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Jam Jadwal</label>
                                <input type="time" wire:model="jamJadwal" class="form-input">
                            </div>
                        </div>

                        @if ($intervalSinkron === 'bulanan')
                            <div>
                                <label class="form-label">Tanggal Jadwal (1-28)</label>
                                <input type="number" wire:model="tanggalJadwal" min="1" max="28" class="form-input">
                            </div>
                        @endif

                        <label class="flex items-center gap-3 cursor-pointer p-3 rounded-lg border border-bg-elevated hover:bg-black/5 transition-colors">
                            <div class="relative flex items-center">
                                <input type="checkbox" wire:model="isActive" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-primary transition-colors"></div>
                                <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5"></div>
                            </div>
                            <div class="text-sm font-medium text-slate-800">Aktif</div>
                        </label>
                    </div>

                    <div class="px-6 py-4 border-t border-bg-elevated flex items-center justify-end gap-3 bg-slate-50 rounded-b-xl">
                        <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                        <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpan">
                            <x-spinner target="simpan" />
                            <span wire:loading.remove wire:target="simpan">Simpan</span>
                            <span wire:loading wire:target="simpan">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>
</div>
