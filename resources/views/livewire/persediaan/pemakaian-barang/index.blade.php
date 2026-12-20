<div>
    <div class="rounded-2xl bg-gradient-to-r from-primary to-primary-hover px-5 py-3.5 mb-4 flex flex-wrap items-center justify-between gap-3 shadow-sm shadow-primary/20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-white leading-tight truncate">Pemakaian Barang</h2>
                <p class="text-xs text-white/75 leading-tight truncate">Distribusi barang dari gudang persediaan ke Ruangan tujuan</p>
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
                        Tambah Pemakaian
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
        <div class="card-simbape p-8 text-center text-slate-500 text-sm mt-4">Pilih OPD dulu di atas.</div>
    @else
        <div class="grid sm:grid-cols-3 gap-3 mb-4 mt-4">
            <x-stat-card color="info" :label="'Total Pemakaian ' . $tahunAnggaran" :value="(string) $jumlahTotal" caption="Seluruh transaksi tahun ini">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="warning" label="Draft" :value="(string) $jumlahDraft" caption="Belum diverifikasi, stok belum berkurang">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="success" label="Terverifikasi" :value="(string) $jumlahTerverifikasi" caption="Stok gudang sudah berkurang">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="bg-gradient-to-br from-white/90 to-white/40 backdrop-blur-2xl border border-white/60 rounded-2xl p-3 shadow-[0_12px_40px_rgb(0,0,0,0.06)] relative overflow-hidden">
            <div class="px-2 pt-1 pb-3 flex flex-wrap items-center gap-3">
                <div class="relative w-full max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input wire:model.live.debounce.500ms="cari" type="text" class="form-input pl-10" placeholder="Cari No Transaksi/Dokumen, ruangan...">
                </div>
                <select wire:model.live="statusFilter" class="form-input w-auto">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="terverifikasi">Terverifikasi</option>
                </select>
            </div>
            <div class="overflow-x-auto rounded-lg border border-bg-elevated">
                <table class="table-simbape w-full">
                    <thead>
                        <tr>
                            <th>No Transaksi</th>
                            <th>Ruangan Tujuan</th>
                            <th>Penerima</th>
                            <th class="text-center">Item</th>
                            <th class="text-right">Nilai</th>
                            <th class="text-center">Status</th>
                            <th class="text-center w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $p)
                            <tr class="hover:bg-black/5 transition-colors">
                                <td class="text-slate-700">
                                    <span class="text-sm font-medium font-mono">{{ $p->no_transaksi }}</span><br>
                                    <span class="text-xs text-slate-500">{{ $p->created_at?->format('d/m/Y') }}</span>
                                </td>
                                <td class="text-slate-700 text-xs">{{ $p->ruangan?->nama }}</td>
                                <td class="text-slate-700 text-xs">{{ $p->penerima?->nama }}</td>
                                <td class="text-center">
                                    <button type="button" wire:click="edit({{ $p->id }})" class="badge-status bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-100" title="Lihat rincian barang">{{ $p->item_count }} Item</button>
                                </td>
                                <td class="text-right font-mono text-slate-800">Rp {{ number_format($p->total_nilai, 0, ',', '.') }}</td>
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
                                            <button wire:click="verifikasi({{ $p->id }})" class="btn-primary !py-1.5 !px-2.5 text-xs flex items-center gap-1" wire:loading.attr="disabled" wire:target="verifikasi({{ $p->id }})" title="Verifikasi -- stok akan berkurang">
                                                <x-spinner target="verifikasi({{ $p->id }})" class="w-3.5 h-3.5" />
                                                <span wire:loading.remove wire:target="verifikasi({{ $p->id }})">Verifikasi</span>
                                            </button>
                                            @if($this->izinkan('boleh_hapus'))
                                                <button @click="confirmHapus('Hapus Pemakaian ' + @js($p->no_transaksi) + '?').then(ok => ok && $wire.call('delete', {{ $p->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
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
                            <tr><td colspan="7" class="text-center text-slate-500 text-sm py-8">Belum ada Pemakaian Barang di tahun {{ $tahunAnggaran }}. Klik "Tambah Pemakaian" utk mulai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($daftar->hasPages())
                <div class="mt-3 px-1">{{ $daftar->links() }}</div>
            @endif
        </div>
    @endif

    {{-- ═══ Modal Tambah/Edit/Lihat -- 2 kolom (kiri Data Pemakaian, kanan
         Barang), sama pola Penerimaan Hibah. Field terkunci kalau
         $itemEdit sudah terverifikasi -- modal yang sama dipakai utk
         MELIHAT transaksi lama, bukan modal terpisah. ═══ --}}
    <div wire:key="pemakaian-modal-{{ $editId ?? 'baru' }}" x-data="{ show: @entangle('isModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-5xl my-auto animate-fade-in">
            @php $terkunci = $itemEdit && $itemEdit->status !== 'draft'; @endphp
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">{{ $terkunci ? 'Detail' : ($editId ? 'Ubah' : 'Tambah') }} Pemakaian Barang</h3>
                    <p class="text-xs text-white/75 leading-tight">{{ $terkunci ? $itemEdit->no_transaksi . ' -- sudah diverifikasi, terkunci' : 'Distribusi barang ke Ruangan tujuan' }}</p>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <form wire:submit="store" class="flex flex-col max-h-[88vh]">
                <div class="p-5 grid md:grid-cols-2 gap-5 overflow-y-auto">
                    {{-- Kolom kiri: Data Pemakaian --}}
                    <div class="space-y-3">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <label class="form-label">Ruangan Tujuan *</label>
                                @if($this->izinkanRute('persediaan.ruangan.index', 'boleh_tambah'))
                                    <button type="button" wire:click="bukaRuangan" class="mb-1.5 text-xs font-semibold text-primary hover:underline">+ Tambah ruangan</button>
                                @endif
                            </div>
                            <div wire:key="pemakaian-ruangan-{{ $ruanganList->count() }}-{{ $ruanganId }}">
                                <x-searchable-select
                                    wire-model="ruanganId"
                                    :options="$ruanganList"
                                    placeholder="Pilih Ruangan"
                                    :selected-label="$ruanganList->firstWhere('id', $ruanganId)?->nama"
                                    empty-text="Belum ada data Ruangan aktif." />
                            </div>
                            @error('ruanganId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        {{-- Penerima -- PIC pegawai via dropdown (dikonfirmasi
                             user 2026-08-15: "ada PIC nama penerima kita
                             sediakan dropdown aja"), BEDA dari Penerimaan Hibah
                             yg otomatis dari Pengurus Barang -- di sini memang
                             harus manual krn bisa siapa saja pegawai di
                             Ruangan tujuan, bukan cuma 1 orang tetap. --}}
                        <div>
                            <label class="form-label">Penerima (PIC) *</label>
                            <x-searchable-select
                                wire-model="penerimaId"
                                :options="$pegawaiList"
                                placeholder="Pilih pegawai penerima"
                                :selected-label="$pegawaiList->firstWhere('id', (int) $penerimaId)?->nama"
                                empty-text="Belum ada data Pegawai utk OPD/UPT ini." />
                            @error('penerimaId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <div class="flex-1 min-w-[10rem]">
                                <label class="form-label">No Dokumen <span class="text-xs text-slate-500 font-normal">(opsional)</span></label>
                                <input type="text" wire:model="noDokumen" class="form-input" placeholder="cth. Surat Permintaan Barang" @disabled($terkunci)>
                                @error('noDokumen') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div class="w-36 shrink-0">
                                <label class="form-label">Tanggal</label>
                                <input type="date" wire:model="tglDokumen" class="form-input" @disabled($terkunci)>
                                @error('tglDokumen') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="form-label">Keterangan <span class="text-xs text-slate-500 font-normal">(opsional)</span></label>
                            <textarea wire:model="keterangan" rows="2" class="form-input" @disabled($terkunci)></textarea>
                        </div>
                    </div>

                    {{-- Kolom kanan: Barang -- pola SAMA "tambah 1-per-1 + daftar
                         mengalir", TAPI barang HANYA dari yg py stok tersedia
                         (BEDA dari Penerimaan Hibah yg bebas semua barang
                         aktif, krn ini KELUAR). --}}
                    <div>
                        <label class="form-label">Barang Dipakai *</label>

                        @unless($terkunci)
                            <div class="border border-bg-elevated rounded-lg p-3 space-y-3">
                                <div>
                                    <label class="text-[11px] text-slate-500">Barang (cuma yg py stok)</label>
                                    <x-searchable-select
                                        wire-model="barangId"
                                        :options="$barangList"
                                        placeholder="Cari & pilih barang"
                                        :selected-label="$barangList->firstWhere('id', $barangId)?->nama"
                                        empty-text="Tidak ada barang dengan stok tersedia di OPD/UPT ini." />
                                    @error('barangId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <div class="flex flex-wrap items-end gap-3">
                                    <div class="w-28">
                                        <label class="text-[11px] text-slate-500">Kuantitas</label>
                                        <input type="number" step="0.01" wire:model="kuantitasBaru" class="form-input">
                                        @error('kuantitasBaru') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="flex-1 min-w-[10rem]">
                                        <label class="text-[11px] text-slate-500">Harga</label>
                                        <input type="number" step="0.01" wire:model="hargaBaru" class="form-input">
                                        @error('hargaBaru') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                    <button type="button" wire:click="tambahItemKeStaging" class="btn-primary shrink-0" wire:loading.attr="disabled" wire:target="tambahItemKeStaging">
                                        <x-spinner target="tambahItemKeStaging" class="w-4 h-4" />
                                        <span wire:loading.remove wire:target="tambahItemKeStaging">Tambah</span>
                                    </button>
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
                                            = <span class="font-mono font-medium text-slate-700">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</span>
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
                            <div class="p-3 flex justify-between items-center bg-slate-50 rounded-b-lg border border-t-0 border-bg-elevated -mt-3">
                                <span class="text-sm font-semibold text-slate-700">Total Nilai</span>
                                <span class="text-sm font-mono font-semibold text-slate-800">Rp {{ number_format($totalDipilih, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                    <button type="button" @click="show = false" class="btn-ghost">{{ $terkunci ? 'Tutup' : 'Batal' }}</button>
                    @unless($terkunci)
                        <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="store">
                            <x-spinner target="store" />
                            <span wire:loading.remove wire:target="store">Simpan</span>
                            <span wire:loading wire:target="store">Menyimpan...</span>
                        </button>
                    @endunless
                </div>
            </form>
        </div>
    </div>
    {{-- Tambah Ruangan cepat (saudara modal Pemakaian, bukan nested) --}}
    <div wire:key="pemakaian-ruangan-modal" x-data="{ show: @entangle('ruanganModalOpen') }" x-show="show" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-bg-secondary border border-bg-elevated rounded-xl shadow-2xl w-full max-w-md my-auto animate-fade-in">
            <div class="px-6 py-4 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <h3 class="text-base font-bold text-white leading-tight">Tambah Ruangan</h3>
                <p class="text-xs text-white/75 leading-tight">Kode dibuat otomatis; ruangan langsung terpilih</p>
            </div>
            <form wire:submit="simpanRuangan">
                <div class="p-6">
                    <label class="form-label">Nama Ruangan *</label>
                    <input type="text" wire:model="namaRuanganBaru" maxlength="100" class="form-input" placeholder="cth. Ruang Kepegawaian">
                    @error('namaRuanganBaru') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="px-6 py-3 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                    <button type="button" @click="show = false" class="btn-ghost">Batal</button>
                    <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpanRuangan">
                        <x-spinner target="simpanRuangan" />
                        Simpan &amp; Pilih
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
