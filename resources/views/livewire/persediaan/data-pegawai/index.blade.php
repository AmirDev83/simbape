<div>
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="page-title">Data Pegawai</h2>
            <p class="page-subtitle">Pegawai yang terlibat dalam pengelolaan barang persediaan.</p>
        </div>
        @if($this->izinkan('boleh_tambah'))
            <button wire:click="bukaTambah" class="btn-primary flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Pegawai
            </button>
        @endif
    </div>

    <div class="mb-4 flex gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <svg class="w-5 h-5 shrink-0 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <div>
            <p class="font-semibold">Tidak perlu memasukkan semua pegawai.</p>
            <p>Tambahkan hanya yang diperlukan SIMBAPE: pimpinan dan bendahara, PPTK, pejabat penatausahaan dan pengurus barang, panitia penerima barang, penerima (PIC) barang di ruangan, serta pengguna aplikasi.</p>
        </div>
    </div>

    <x-opd-unit-kerja-picker :istimewa="$istimewa" :opd="$opd" />

    <div class="card-simbape">
        <div class="mb-5">
            <div class="relative w-full max-w-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input wire:model.live.debounce.500ms="search" type="text" class="form-input pl-10" placeholder="Cari nama/NIP/jabatan...">
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-bg-elevated">
            <table class="table-simbape w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Pegawai</th>
                        <th>OPD / UPT</th>
                        <th>Jabatan</th>
                        <th class="text-center">Sumber</th>
                        <th class="text-center">Status</th>
                        <th class="text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pegawais as $index => $pegawai)
                        <tr>
                            <td class="text-center">{{ $pegawais->firstItem() + $index }}</td>
                            <td>
                                <div class="text-slate-800 font-medium">{{ $pegawai->nama }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $pegawai->nip }}</div>
                            </td>
                            <td class="text-slate-600 text-sm">
                                {{ $pegawai->nama_opd ?? '-' }}
                                @if($pegawai->nama_unit_kerja)
                                    <div class="text-xs text-slate-500">{{ $pegawai->nama_unit_kerja }}</div>
                                @endif
                            </td>
                            <td class="text-slate-600 text-sm">{{ $pegawai->jabatan ?: '-' }}</td>
                            <td class="text-center">
                                @if($pegawai->sumber_data === 'simpeg')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-400 border border-blue-500/20">apisimak</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-500/10 text-slate-500 border border-slate-500/20">Manual</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($this->izinkan('boleh_ubah'))
                                    <button type="button" @click="konfirmasi(@js(($pegawai->status_aktif ? 'Nonaktifkan ' : 'Aktifkan kembali ') . $pegawai->nama . '?'), @js($pegawai->status_aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'), 'Batal').then(ok => ok && $wire.call('ubahStatus', {{ $pegawai->id }}))" class="{{ $pegawai->status_aktif ? 'badge-success' : 'badge-danger' }} cursor-pointer hover:opacity-75" title="Klik untuk {{ $pegawai->status_aktif ? 'menonaktifkan' : 'mengaktifkan' }}">{{ $pegawai->status_aktif ? 'Aktif' : 'Nonaktif' }}</button>
                                @else
                                    <span class="{{ $pegawai->status_aktif ? 'badge-success' : 'badge-danger' }}">{{ $pegawai->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($this->izinkan('boleh_ubah'))
                                        <button wire:click="edit({{ $pegawai->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                    @if($this->izinkan('boleh_hapus'))
                                    <button @click="confirmHapus('Hapus pegawai ' + @js($pegawai->nama) + '? Namanya tetap tercatat di dokumen dan riwayat lama.').then(ok => ok && $wire.call('delete', {{ $pegawai->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-500">Tidak ada data pegawai ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-paginasi :paginator="$pegawais" satuan="pegawai" />
    </div>

    {{-- Modal Edit -- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari
         `@if($isModalOpen)`, pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Edit Data Pegawai</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="store">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Nama *</label>
                            <input type="text" wire:model="nama" class="form-input">
                            @error('nama') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label">Jabatan</label>
                                <input type="text" wire:model="jabatan" class="form-input">
                                @error('jabatan') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="form-label">Jenis Kelamin</label>
                                <select wire:model="jenis_kelamin" class="form-input">
                                    <option value="">-</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                        </div>
                        <p class="text-xs text-slate-500">NIP, OPD, dan Unit Kerja tidak bisa diubah dari sini — hapus lalu tambah ulang lewat NIP kalau perlu pindah unit.</p>
                    </div>
                    <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                        <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                        <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="store">
                            <x-spinner target="store" />
                            <span wire:loading.remove wire:target="store">Simpan</span>
                            <span wire:loading wire:target="store">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>

    {{-- Modal Tambah -- entangle KE `isAddModalOpen` (beda dari modal Edit
         di atas), `wire:key` anak `PilihPegawaiOpd` pakai `$tambahKeySeq`
         biar remount fresh tiap dibuka (lihat catatan di komponen PHP). --}}
    <div x-data="{ show: @entangle('isAddModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Tambah Pegawai</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <div class="p-6">
                    <p class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-900">Pilih hanya pegawai yang terkait pengelolaan barang di SIMBAPE, bukan seluruh pegawai OPD.</p>
                    <livewire:shared.pilih-pegawai-opd.index :awal-opd-id="$opdId" :awal-unit-kerja-id="$unitKerjaId" wire:key="pilih-pegawai-opd-persediaan-{{ $tambahKeySeq }}" />
                </div>
            </div>
    </div>
</div>
