<div>
    <div class="mb-6">
        <h2 class="page-title">Panitia Penerima Barang</h2>
        <p class="page-subtitle">Panitia Pemeriksa/Penerima Barang per OPD/UPT — Ketua + Anggota, dipakai untuk BAP serah terima barang.</p>
    </div>

    <x-opd-unit-kerja-picker
        :istimewa="$istimewa"
        :opds="$opds"
        :opd="$opd"
        :unit-kerja-list="$unitKerjaList"
        :unit-kerja-terpilih="$unitKerjaTerpilih" />

    @if(! $opd)
        <div class="card-simbape p-8 text-center text-slate-500 text-sm">Pilih OPD dulu di atas.</div>
    @else
        <p class="text-xs text-slate-500 mb-4">Menampilkan data: <span class="font-medium text-slate-700">{{ $opd->nama }}{{ $unitKerjaTerpilih ? ' — UPT ' . $unitKerjaTerpilih->nama : ' (OPD langsung)' }}</span></p>

        <div class="card-simbape mb-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Nomor SK Panitia</h3>
            <form wire:submit="simpanSk" class="grid sm:grid-cols-[1fr_auto_auto] gap-3 items-end">
                <div>
                    <label class="form-label">Nomor SK <span class="text-xs text-slate-500 font-normal">(opsional)</span></label>
                    <input type="text" wire:model="noSk" class="form-input">
                    @error('noSk') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="w-40">
                    <label class="form-label">Tgl SK</label>
                    <input type="date" wire:model="tglSk" class="form-input">
                    @error('tglSk') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <button type="submit" class="btn-primary flex items-center gap-2 shrink-0" wire:loading.attr="disabled" wire:target="simpanSk">
                    <x-spinner target="simpanSk" />
                    <span wire:loading.remove wire:target="simpanSk">Simpan SK</span>
                    <span wire:loading wire:target="simpanSk">Menyimpan...</span>
                </button>
            </form>
        </div>

        <div class="card-simbape">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Anggota Panitia</h3>

            <div class="grid sm:grid-cols-[1fr_auto_auto] gap-3 items-end mb-4">
                <div>
                    <label class="form-label">Pegawai</label>
                    <x-searchable-select
                        wire-model="pegawaiId"
                        :options="$pegawaiList"
                        placeholder="Pilih Pegawai"
                        :selected-label="$pegawaiList->firstWhere('id', $pegawaiId)?->nama"
                        empty-text="Belum ada Pegawai utk OPD/UPT ini." />
                    @error('pegawaiId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="w-40">
                    <label class="form-label">Jabatan</label>
                    <select wire:model="jabatanPanitia" class="form-input">
                        @foreach($jabatanList as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if($this->izinkan('boleh_tambah'))
                    <button wire:click="tambahAnggota" class="btn-primary flex items-center gap-2 shrink-0" wire:loading.attr="disabled" wire:target="tambahAnggota">
                        <x-spinner target="tambahAnggota" />
                        <span wire:loading.remove wire:target="tambahAnggota">Tambah</span>
                    </button>
                @endif
            </div>

            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full">
                    <thead>
                        <tr>
                            <th class="w-12 text-center">No</th>
                            <th>Nama Pegawai</th>
                            <th>NIP</th>
                            <th class="text-center w-32">Jabatan</th>
                            <th class="text-center w-16">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($panitia?->anggota ?? collect()) as $i => $a)
                            <tr class="hover:bg-black/5 transition-colors">
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td class="text-slate-800">{{ $a->pegawai?->nama }}</td>
                                <td class="text-slate-600 font-mono text-xs">{{ $a->pegawai?->nip }}</td>
                                <td class="text-center">
                                    @if($a->jabatan_panitia === 'ketua')
                                        <span class="badge-success">Ketua</span>
                                    @elseif($a->jabatan_panitia === 'sekretaris')
                                        <span class="badge-warning">Sekretaris</span>
                                    @else
                                        <span class="badge-status bg-slate-100 text-slate-600 border-slate-200">Anggota</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($this->izinkan('boleh_hapus'))
                                        <button @click="confirmHapus('Hapus ' + @js($a->pegawai?->nama) + ' dari panitia?').then(ok => ok && $wire.call('hapusAnggota', {{ $a->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-slate-500 text-sm py-8">Belum ada anggota panitia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
