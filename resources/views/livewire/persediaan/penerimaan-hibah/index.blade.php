<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Penerimaan Hibah</h2>
                <p class="text-xs text-white/75 leading-tight truncate">Barang masuk dari donasi/hibah -- tanpa RKA, tanpa Order Barang</p>
            </div>
        </div>
        @if($opd)
            <div class="flex items-center gap-2 flex-wrap">
                <select wire:model.live="tahunAnggaran" class="rounded-lg bg-white/95 border-0 text-slate-800 text-sm font-medium px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-white/50">
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
                @if($this->izinkan('boleh_tambah'))
                    <button wire:click="bukaTambah" class="rounded-lg bg-white text-primary hover:bg-white/90 text-sm font-semibold px-3.5 py-2 flex items-center gap-2 shrink-0 transition-colors shadow-sm" wire:loading.attr="disabled" wire:target="bukaTambah">
                        <x-spinner target="bukaTambah" class="w-4 h-4 text-primary" />
                        <svg wire:loading.remove wire:target="bukaTambah" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Penerimaan
                    </button>
                @endif
            </div>
        @endif
    </div>

    <x-opd-unit-kerja-picker
        :istimewa="$istimewa"
        :opds="$opds"
        :opd="$opd"
        :unit-kerja-list="$unitKerjaList"
        :unit-kerja-terpilih="$unitKerjaTerpilih" />

    @if(! $opd)
    @else
        <div class="grid sm:grid-cols-3 gap-3 mb-4 mt-4">
            <x-stat-card color="info" :label="'Total Penerimaan ' . $tahunAnggaran" :value="(string) $jumlahTotal" caption="Seluruh transaksi tahun ini">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="warning" label="Draft" :value="(string) $jumlahDraft" caption="Belum diverifikasi, stok belum bertambah">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="success" label="Terverifikasi" :value="(string) $jumlahTerverifikasi" caption="Stok gudang sudah bertambah">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="bg-gradient-to-br from-white/90 to-white/40 backdrop-blur-2xl border border-white/60 rounded-2xl p-3 shadow-[0_12px_40px_rgb(0,0,0,0.06)] relative overflow-hidden">
            <div class="px-2 pt-1 pb-3 flex flex-wrap items-stretch gap-3">
                <div class="relative flex-1 min-w-[16rem]">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input wire:model.live.debounce.500ms="cari" type="text" class="form-input pl-10" placeholder="Cari No Transaksi/Dokumen, pemberi...">
                </div>
                <select wire:model.live="statusFilter" class="form-input w-auto">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="terverifikasi">Terverifikasi</option>
                </select>
                @if($opd && $this->izinkan('boleh_ekspor'))
                    <button type="button" wire:click="exportExcel" class="inline-flex items-center justify-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-100" wire:loading.attr="disabled" wire:target="exportExcel">
                        <x-spinner target="exportExcel" class="w-4 h-4" />
                        <svg wire:loading.remove wire:target="exportExcel" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M5 19h14"></path></svg>
                        Export Excel
                    </button>
                @endif
            </div>
            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full">
                    <thead>
                        <tr>
                            <th>No Dokumen / Tanggal</th>
                            <th>Pemberi Hibah</th>
                            <th class="text-center">Item</th>
                            <th class="text-right">Nilai</th>
                            <th class="text-center">Status</th>
                            <th class="text-center w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $p)
                            {{-- BUKAN lagi wire:click di <tr> -- klik sembarang di
                                 baris dulu langsung buka modal, dikoreksi user
                                 2026-08-15 (bandingkan dgn RKA yg per-kolom).
                                 Sekarang cuma kolom Item/Status/Aksi yg bisa
                                 dibuka, kolom lain murni teks. --}}
                            <tr class="hover:bg-black/5 transition-colors">
                                <td class="text-slate-700">
                                    <span class="text-sm font-medium">{{ $p->no_dokumen }}</span><br>
                                    <span class="text-xs text-slate-500">{{ $p->tgl_dokumen?->format('d/m/Y') }} · <span class="font-mono">{{ $p->no_transaksi }}</span></span>
                                </td>
                                <td class="text-slate-700 text-xs">{{ $p->rekanan?->nama_perusahaan }}</td>
                                <td class="text-center">
                                    <button type="button" wire:click="edit({{ $p->id }})" class="badge-status bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-100" title="Lihat rincian barang">{{ $p->item->count() }} Item</button>
                                </td>
                                <td class="text-right font-mono text-slate-800">Rp {{ number_format($p->item->sum('subtotal') ?? 0, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    @if($p->status === 'terverifikasi')
                                        <button type="button" wire:click="edit({{ $p->id }})" class="badge-success" title="Lihat detail">Terverifikasi</button>
                                    @else
                                        <button type="button" wire:click="edit({{ $p->id }})" class="badge-warning" title="Lihat/ubah detail">Draft</button>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if($p->status === 'draft')
                                            <button wire:click="verifikasi({{ $p->id }})" class="btn-primary !py-1.5 !px-2.5 text-xs flex items-center gap-1" wire:loading.attr="disabled" wire:target="verifikasi({{ $p->id }})" title="Verifikasi -- stok akan bertambah">
                                                <x-spinner target="verifikasi({{ $p->id }})" class="w-3.5 h-3.5" />
                                                <span wire:loading.remove wire:target="verifikasi({{ $p->id }})">Verifikasi</span>
                                            </button>
                                            @if($this->izinkan('boleh_hapus'))
                                                <button @click="confirmHapus('Hapus Penerimaan ' + @js($p->no_transaksi) + '?').then(ok => ok && $wire.call('delete', {{ $p->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            @endif
                                        @else
                                            <button wire:click="edit({{ $p->id }})" class="btn-ghost !py-1.5 !px-2.5 text-xs">Lihat</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-slate-500 text-sm py-8">Belum ada Penerimaan Hibah di tahun {{ $tahunAnggaran }}. Klik "Tambah Penerimaan" utk mulai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($daftar->hasPages())
                <div class="mt-3 px-1">{{ $daftar->links() }}</div>
            @endif
        </div>
    @endif

    {{-- ═══ Modal Tambah/Edit/Lihat -- 2 kolom (kiri Data Penerimaan, kanan
         Barang) sesuai docs/design.md. Field terkunci (readonly) kalau
         $itemEdit sudah terverifikasi -- modal yang sama dipakai utk
         MELIHAT transaksi lama, bukan modal terpisah. ═══ --}}
    <div wire:key="penerimaan-hibah-modal-{{ $editId ?? 'baru' }}" x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-5xl my-auto animate-fade-in">
            @php $terkunci = $itemEdit && $itemEdit->status !== 'draft'; @endphp
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">{{ $terkunci ? 'Detail' : ($editId ? 'Ubah' : 'Tambah') }} Penerimaan Hibah</h3>
                    <p class="text-xs text-white/75 leading-tight">{{ $terkunci ? $itemEdit->no_transaksi . ' -- sudah diverifikasi, terkunci' : 'Barang masuk dari donasi/hibah' }}</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form wire:submit="store" class="flex flex-col max-h-[88vh]">
                <div class="p-5 grid md:grid-cols-2 gap-5 overflow-y-auto">
                    {{-- Kolom kiri: Data Penerimaan --}}
                    <div class="space-y-3">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <label class="form-label">Pemberi Hibah (Rekanan) *</label>
                                @if($this->izinkanRute('persediaan.rekanan.index', 'boleh_tambah'))
                                    <button type="button" wire:click="bukaRekanan" class="mb-1.5 text-xs font-semibold text-primary hover:underline">+ Tambah rekanan</button>
                                @endif
                            </div>
                            <div wire:key="hibah-rekanan-{{ $rekananList->count() }}-{{ $rekananId }}">
                                <x-searchable-select
                                    wire-model="rekananId"
                                    :options="$rekananList"
                                    placeholder="Pilih Rekanan/Pemberi"
                                    :selected-label="$rekananList->firstWhere('id', $rekananId)?->nama"
                                    empty-text="Belum ada data Rekanan aktif." />
                            </div>
                            @error('rekananId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <div class="flex-1 min-w-[10rem]">
                                <label class="form-label">No Dokumen (Surat Hibah) *</label>
                                <input type="text" wire:model="noDokumen" class="form-input" placeholder="cth. 900/HIBAH/12/2026" @disabled($terkunci)>
                                @error('noDokumen') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div class="w-36 shrink-0">
                                <label class="form-label">Tanggal *</label>
                                <input type="date" wire:model="tglDokumen" class="form-input" @disabled($terkunci)>
                                @error('tglDokumen') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <div class="flex-1 min-w-[10rem]">
                                <label class="form-label">No BAP (Berita Acara Penerimaan) *</label>
                                <input type="text" wire:model="noBap" class="form-input" @disabled($terkunci)>
                                @error('noBap') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div class="w-36 shrink-0">
                                <label class="form-label">Tanggal *</label>
                                <input type="date" wire:model="tglBap" class="form-input" @disabled($terkunci)>
                                @error('tglBap') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        {{-- Penerima OTOMATIS dari Pengurus Barang OPD/UPT ini --
                             BUKAN dipilih manual (dikoreksi user 2026-08-15: "sudah
                             ada Pengurus Barang, bukannya mereka penerima barang
                             hibah juga" -- benar, jangan input ulang. Sama pola PPTK
                             di RKA/Pengadaan: kotak info read-only, bukan dropdown). --}}
                        <div class="flex items-center gap-3 p-2.5 rounded-lg border {{ $pengurusBarangAktif ? 'border-bg-elevated bg-slate-50' : 'border-amber-500/30 bg-amber-500/10' }}">
                            <div class="w-9 h-9 rounded-full {{ $pengurusBarangAktif ? 'bg-primary/10 text-primary' : 'bg-amber-500/20 text-amber-600' }} flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs text-slate-500">Penerima <span class="text-slate-500">(otomatis, Pengurus Barang)</span></p>
                                @if($pengurusBarangAktif)
                                    <p class="text-sm font-medium text-slate-800 truncate">{{ $pengurusBarangAktif->pegawai?->nama }}</p>
                                @else
                                    <p class="text-sm font-medium text-amber-700">⚠ Belum ditetapkan</p>
                                @endif
                            </div>
                        </div>

                        @if($bolehTetapkanPengurus && ! $terkunci)
                            @if(! $isiPengurus)
                                <button type="button" wire:click="$set('isiPengurus', true)" class="text-xs font-semibold text-primary hover:underline">{{ $pengurusBarangAktif ? 'Ganti Pengurus Barang' : '+ Tetapkan Pengurus Barang' }}</button>
                            @else
                                <div class="p-3 rounded-lg border border-bg-elevated bg-slate-50 space-y-2">
                                    <div wire:key="hibah-pengurus-{{ $pegawaiPengurusList->count() }}-{{ $pengurusPegawaiId }}">
                                        <x-searchable-select wire-model="pengurusPegawaiId" :options="$pegawaiPengurusList" placeholder="Pilih pegawai"
                                            :selected-label="optional($pegawaiPengurusList->firstWhere('id', (int) $pengurusPegawaiId))->nama"
                                            empty-text="Belum ada pegawai di OPD/UPT ini." />
                                    </div>
                                    @error('pengurusPegawaiId') <span class="text-xs text-red-400 block">{{ $message }}</span> @enderror
                                    @if($pegawaiKeySeq)
                                        <livewire:shared.pilih-pegawai-opd.index :awal-opd-id="$opdId" :awal-unit-kerja-id="$unitKerjaId" wire:key="hibah-pegawai-baru-{{ $pegawaiKeySeq }}" />
                                    @elseif($bolehTambahPegawai)
                                        <button type="button" wire:click="bukaPegawaiBaru" class="text-xs text-primary hover:underline">Belum ada di daftar? Tambah pegawai</button>
                                    @endif
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="$set('isiPengurus', false)" class="btn-ghost !py-1.5 text-xs">Batal</button>
                                        <button type="button" wire:click="tetapkanPengurus" class="btn-primary !py-1.5 !px-3 text-xs" wire:loading.attr="disabled" wire:target="tetapkanPengurus">Tetapkan</button>
                                    </div>
                                </div>
                            @endif
                        @endif

                        {{-- Dokumen (wajib) diprioritaskan sebelum Keterangan
                             (opsional) -- dikoreksi user 2026-08-15. --}}
                        {{-- `namaFileBaru` -- state Alpine LOKAL murni (bukan
                             `@js($properti-php)`), isi begitu file dipilih di
                             input, SEBELUM form disubmit -- tanpa ini, UI sama
                             sekali tidak menunjukkan file sudah dipilih utk
                             transaksi BARU (blm ada $itemEdit->path_dokumen
                             krn belum tersimpan), operator ngira upload gagal
                             padahal cuma gak ada feedback visual. Bug nyata
                             ditemukan user 2026-08-15. --}}
                        <div>
                            <label class="form-label">Dokumen Bukti (PDF) {{ $editId ? '' : '*' }}</label>
                            <x-unggah-pdf model="dokumenBukti" :terkunci="$terkunci"
                                :tersimpan-url="$itemEdit?->path_dokumen ? route('penerimaan-hibah.preview', $itemEdit->id) : null"
                                :tersimpan-nama="$itemEdit?->path_dokumen ? basename($itemEdit->path_dokumen) : null" />
                        </div>

                        <div>
                            <label class="form-label">Keterangan <span class="text-xs text-slate-500 font-normal">(opsional)</span></label>
                            <textarea wire:model="keterangan" rows="2" class="form-input" @disabled($terkunci)></textarea>
                        </div>
                    </div>

                    {{-- Kolom kanan: Barang -- pola SAMA "tambah 1-per-1 + daftar
                         mengalir" (RKA/Pengadaan), TAPI barang dipilih BEBAS dari
                         master Barang (tidak terikat RKA/pagu, karena Hibah tidak
                         ada anggaran sama sekali). --}}
                    <div>
                        <label class="form-label">Barang Diterima *</label>

                        @unless($terkunci)
                            <div class="border border-bg-elevated rounded-lg p-3 space-y-3">
                                <div>
                                    <label class="text-[11px] text-slate-500">Barang</label>
                                    <x-searchable-select
                                        wire-model="barangId"
                                        :options="$barangList"
                                        placeholder="Cari & pilih barang"
                                        :selected-label="$barangList->firstWhere('id', $barangId)?->nama"
                                        empty-text="Semua barang aktif sudah ditambahkan." />
                                    @error('barangId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <div class="flex flex-wrap items-end gap-3">
                                    <div class="w-28">
                                        <label class="text-[11px] text-slate-500">Kuantitas</label>
                                        <input type="number" step="0.01" wire:model="kuantitasBaru" class="form-input">
                                        @error('kuantitasBaru') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="flex-1 min-w-[10rem]">
                                        <label class="text-[11px] text-slate-500">Harga Taksir</label>
                                        <x-input-rupiah model="hargaBaru" />
                                        @error('hargaBaru') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                    <button type="button" wire:click="tambahItemKeStaging" class="btn-primary shrink-0" wire:loading.attr="disabled" wire:target="tambahItemKeStaging">
                                        <x-spinner target="tambahItemKeStaging" class="w-4 h-4" />
                                        <span wire:loading.remove wire:target="tambahItemKeStaging">Tambah</span>
                                    </button>
                                </div>
                                <div x-data x-show="Number($wire.kuantitasBaru) > 0 && Number($wire.hargaBaru) > 0" x-cloak class="flex items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2">
                                    <span class="text-xs font-semibold text-blue-700">Subtotal</span>
                                    <span class="font-mono text-base font-bold text-blue-700" x-text="'Rp ' + Math.round(Number($wire.kuantitasBaru || 0) * Number($wire.hargaBaru || 0)).toLocaleString('id-ID')"></span>
                                </div>
                            </div>
                        @endunless

                        <div class="{{ $terkunci ? '' : 'mt-3' }} divide-y divide-bg-elevated rounded-lg border border-bg-elevated max-h-72 overflow-y-auto">
                            @forelse($itemDipilih as $i => $it)
                                <div class="p-3">
                                    <p class="text-sm font-medium text-slate-800" title="{{ $it['nama'] }}">{{ $it['nama'] }}</p>
                                    <div class="flex items-center justify-between gap-3 mt-1">
                                        <p class="text-xs text-slate-500">
                                            {{ $it['satuan'] }} ·
                                            {{ rtrim(rtrim(number_format($it['kuantitas'], 2, ',', '.'), '0'), ',') }} × Rp {{ number_format($it['harga'], 0, ',', '.') }}
                                            = <span class="rounded-md bg-blue-50 px-2 py-0.5 font-mono font-semibold text-blue-700 whitespace-nowrap">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</span>
                                        </p>
                                        @unless($terkunci)
                                            <button type="button" wire:click="hapusItemDariStaging({{ $i }})" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors shrink-0" title="Hapus">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        @endunless
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-slate-500 text-sm py-6">Belum ada barang ditambahkan.</div>
                            @endforelse
                        </div>
                        @if(! empty($itemDipilih))
                            <div class="p-3 flex justify-between items-center bg-blue-50 rounded-b-lg border border-t-0 border-blue-200 -mt-3">
                                <span class="text-sm font-semibold text-slate-700">Total Nilai</span>
                                <span class="text-base font-mono font-bold text-blue-700">Rp {{ number_format($totalDipilih, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                    <button type="button" @click="show = false" class="btn-ghost">{{ $terkunci ? 'Tutup' : 'Batal' }}</button>
                    @unless($terkunci)
                        <button type="submit" class="btn-primary flex items-center gap-2 disabled:opacity-50" wire:loading.attr="disabled" wire:target="store, dokumenBukti">
                            <x-spinner target="store" />
                            <span wire:loading.remove wire:target="store">Simpan</span>
                            <span wire:loading wire:target="store">Menyimpan...</span>
                        </button>
                    @endunless
                </div>
            </form>
        </div>
    </div>

    @include('livewire.persediaan.partials.rekanan-cepat')
</div>
