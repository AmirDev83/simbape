<div>
    <div class="mb-6">
        <h2 class="page-title">Data Pengurus Pekerjaan</h2>
        <p class="page-subtitle">Penugasan jabatan per OPD/UPT — PPTK boleh lebih dari satu. Tahun aktif: {{ $tahunAktif }}.</p>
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

        <div class="card-simbape">
            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full">
                    <thead>
                        <tr>
                            <th>Jabatan</th>
                            <th>Pegawai Ditugaskan</th>
                            <th class="text-center w-20">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($jabatanList as $kode => $nama)
                            @if($kode === 'ppk')
                                <tr>
                                    <td class="font-medium text-slate-800 align-top">{{ $nama }}</td>
                                    <td class="text-slate-600">
                                        @forelse($daftarPptk as $p)
                                            @php $akun = $akunPptk->get($p->pegawai_id); @endphp
                                            <div class="flex flex-wrap items-center gap-2 py-1" wire:key="pptk-{{ $p->id }}">
                                                <span>{{ $p->pegawai?->nama ?? '-' }} <span class="text-xs text-slate-500 font-mono">({{ $p->pegawai?->nip ?? '-' }})</span></span>
                                                <span class="text-xs text-slate-500">· {{ $p->nama_jabatan ?: 'PPTK' }}</span>
                                                @if($this->izinkan('boleh_ubah'))
                                                    <button type="button" wire:click="bukaUbahJabatan({{ $p->id }})" class="text-slate-400 hover:text-primary" title="Ubah nama jabatan">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                    </button>
                                                @endif
                                                @if($akun)
                                                    <span class="badge-success">Akun {{ $akun->level?->nama }}</span>
                                                @elseif($this->izinkan('boleh_tambah'))
                                                    <button type="button" @click="konfirmasi(@js('Buatkan akun login PPTK untuk ' . $p->pegawai?->nama . '?'), 'Ya, Buatkan', 'Batal').then(ok => ok && $wire.call('buatAkun', {{ $p->id }}))" class="text-xs font-semibold text-primary hover:underline">Buatkan Akun</button>
                                                @endif
                                                @php $pegang = $pegangRka->get($p->pegawai_id); @endphp
                                                @if($pegang)
                                                    <span class="text-xs text-slate-500">{{ $pegang }} sub kegiatan ({{ $tahunAktif }})</span>
                                                @endif
                                                @if($this->izinkan('boleh_ubah'))
                                                    <button type="button" wire:click="bukaGanti({{ $p->id }})" class="text-xs font-semibold text-primary hover:underline">Ganti</button>
                                                @endif
                                                @if(! $pegangRka->has($p->pegawai_id) && $this->izinkan('boleh_ubah'))
                                                    <button type="button" @click="confirmHapus('Keluarkan ' + @js($p->pegawai?->nama) + ' dari daftar PPTK?').then(ok => ok && $wire.call('hapusPptk', {{ $p->id }}))" class="p-1 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20" title="Keluarkan">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                    </button>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-slate-500 italic text-xs">Belum ditugaskan</span>
                                        @endforelse
                                    </td>
                                    <td class="text-center align-top">
                                        @if($this->izinkan('boleh_tambah'))
                                            <button wire:click="bukaModal('ppk')" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="Tambah PPTK">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                                @continue
                            @endif
                            @php $a = $assigned->get($kode); @endphp
                            <tr>
                                <td class="font-medium text-slate-800">{{ $nama }}</td>
                                <td class="text-slate-600">
                                    @if($a)
                                        {{ $a->pegawai->nama ?? '-' }} <span class="text-xs text-slate-500 font-mono">({{ $a->pegawai->nip ?? '-' }})</span>
                                        <span class="block text-xs text-slate-500">{{ $a->nama_jabatan ?: $jabatanBawaan->get($kode) }}</span>
                                    @else
                                        <span class="text-slate-500 italic text-xs">Belum ditugaskan</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($a ? $this->izinkan('boleh_ubah') : $this->izinkan('boleh_tambah'))
                                        <button wire:click="bukaModal('{{ $kode }}')" class="p-1.5 rounded bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors" title="{{ $a ? 'Ganti' : 'Tetapkan' }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- `x-show`+Alpine `@entangle` (2026-08-10, konversi dari `@if($isModalOpen)`,
         pola baku dari RKA). --}}
    <div x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-lg my-auto animate-fade-in">
                <div class="px-6 py-4 border-b border-bg-elevated flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">{{ $ubahId ? 'Ubah Jabatan PPTK' : ($gantiId ? 'Ganti PPTK' : 'Tetapkan ' . ($jabatanList[$jabatanDipilih] ?? '')) }}</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="simpan">
                    <div class="p-6 space-y-4">
                        @if($gantiId)
                            <p class="text-sm text-slate-600 rounded-lg border border-amber-200 bg-amber-50 p-3">
                                <span class="font-semibold">{{ $namaDiganti }}</span> diganti untuk <span class="font-semibold">tahun {{ $tahunAktif }}</span>: RKA tahun itu pindah ke pengganti. RKA tahun lain dan Order yang sudah dibuat tidak berubah.
                            </p>
                        @endif
                        <div>
                            <label class="form-label">Pegawai *</label>
                            @if($ubahId)
                                <p class="text-sm font-medium text-slate-800">{{ $pegawaiList->firstWhere('id', (int) $pegawaiId)?->nama }}</p>
                            @elseif(! $tampilkanCariBaru)
                                <x-searchable-select
                                    wire-model="pegawaiId"
                                    :options="$pegawaiList"
                                    placeholder="Pilih pegawai"
                                    :selected-label="optional($pegawaiList->firstWhere('id', (int) $pegawaiId))->nama"
                                    empty-text="Belum ada pegawai di OPD/UPT ini." />
                                @error('pegawaiId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror

                                @if($jabatanDipilih === 'ppk')
                                    <button type="button" wire:click="bukaCariBaru" wire:loading.attr="disabled" wire:target="bukaCariBaru" class="text-xs text-primary hover:underline mt-2 inline-flex items-center gap-1.5 disabled:opacity-60">
                                        <x-spinner target="bukaCariBaru" class="w-3.5 h-3.5" />
                                        <span wire:loading.remove wire:target="bukaCariBaru">Pegawai belum ada di daftar? Tambah pegawai</span>
                                        <span wire:loading wire:target="bukaCariBaru">Membuka form pencarian...</span>
                                    </button>
                                @endif
                            @else
                                <div class="p-4 rounded-lg border border-bg-elevated bg-slate-50">
                                    <livewire:shared.pilih-pegawai-opd.index :awal-opd-id="$opdId" :awal-unit-kerja-id="$unitKerjaId" :kunci="true" wire:key="pptk-pilih-pegawai-{{ $opdId }}-{{ $unitKerjaId }}" />
                                    <button type="button" wire:click="$set('tampilkanCariBaru', false)" class="text-xs text-slate-500 hover:underline mt-3">
                                        Batal, kembali ke daftar pegawai
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                    @if($jabatanDipilih)
                        <div class="px-6 pb-6">
                            <label class="form-label">Nama Jabatan di Surat</label>
                            <input type="text" wire:model="namaJabatan" maxlength="200" class="form-input" placeholder="mis. Plt. Kepala Badan ...">
                            <p class="text-xs text-slate-500 mt-1">Tercetak di blok tanda tangan. Tambahkan "Plt." atau "Plh." di depan bila perlu.</p>
                            @if($jabatanDipilih === 'pengurus_barang')
                                <div class="grid grid-cols-2 gap-3 mt-3">
                                    <div>
                                        <label class="form-label">Nomor SK</label>
                                        <input type="text" wire:model="noSk" maxlength="100" class="form-input">
                                    </div>
                                    <div>
                                        <label class="form-label">Tanggal SK</label>
                                        <input type="date" wire:model="tglSk" class="form-input">
                                    </div>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">SK pengangkatan, dikutip di Berita Acara dan Surat Tugas.</p>
                            @endif
                        </div>
                    @endif
                    <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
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
