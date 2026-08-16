<div>
    <div class="mb-6">
        <h2 class="page-title">Data Pengurus Pekerjaan</h2>
        <p class="page-subtitle">Penugasan 5 jabatan per OPD/UPT — dipakai di form Pengadaan/RKA.</p>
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
                            @php $a = $assigned->get($kode); @endphp
                            <tr>
                                <td class="font-medium text-slate-800">{{ $nama }}</td>
                                <td class="text-slate-600">
                                    @if($a)
                                        {{ $a->pegawai->nama ?? '-' }} <span class="text-xs text-slate-500 font-mono">({{ $a->pegawai->nip ?? '-' }})</span>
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
                    <h3 class="text-lg font-bold text-slate-800">Tetapkan {{ $jabatanList[$jabatanDipilih] ?? '' }}</h3>
                    <button type="button" @click="show = false" class="text-slate-500 hover:text-slate-800 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form wire:submit="simpan">
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="form-label">Pegawai *</label>
                            @if($jabatanDipilih === 'ppk')
                                <p class="text-xs text-slate-500 mb-1.5">PPK dicari dari SEMUA OPD (1 orang bisa jadi PPK di lebih dari 1 OPD).</p>
                            @endif

                            @if(! $tampilkanCariBaru)
                                <x-searchable-select
                                    wire-model="pegawaiId"
                                    :options="$pegawaiList"
                                    placeholder="Pilih pegawai"
                                    :selected-label="optional($pegawaiList->firstWhere('id', (int) $pegawaiId))->nama"
                                    :empty-text="$jabatanDipilih === 'ppk' ? 'Belum ada pegawai aktif.' : 'Belum ada pegawai di OPD/UPT ini.'" />
                                @error('pegawaiId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror

                                @if($jabatanDipilih === 'ppk')
                                    <button type="button" wire:click="bukaCariBaru" wire:loading.attr="disabled" wire:target="bukaCariBaru" class="text-xs text-primary hover:underline mt-2 inline-flex items-center gap-1.5 disabled:opacity-60">
                                        <x-spinner target="bukaCariBaru" class="w-3.5 h-3.5" />
                                        <span wire:loading.remove wire:target="bukaCariBaru">Pegawai belum ada di daftar? Cari & tambah via NIP</span>
                                        <span wire:loading wire:target="bukaCariBaru">Membuka form pencarian...</span>
                                    </button>
                                @endif
                            @else
                                <div class="p-4 rounded-lg border border-bg-elevated bg-slate-50">
                                    <livewire:shared.cari-pegawai-nip.index wire:key="cari-pegawai-nip-ppk-{{ $opdId }}-{{ $unitKerjaId }}" />
                                    <button type="button" wire:click="$set('tampilkanCariBaru', false)" class="text-xs text-slate-500 hover:underline mt-3">
                                        Batal, kembali ke daftar pegawai
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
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
