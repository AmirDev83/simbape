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
    @else
        <div class="grid sm:grid-cols-2 gap-3 mb-4 mt-4">
            <x-stat-card color="info" :label="'Total Pemakaian ' . $tahunAnggaran" :value="(string) $jumlahTotal" caption="Seluruh transaksi tahun ini">
                <x-slot:icon>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card color="success" label="Total Nilai" :value="'Rp ' . number_format($totalNilai, 0, ',', '.')" caption="Barang yang sudah disalurkan">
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
                    <input wire:model.live.debounce.500ms="cari" type="text" class="form-input pl-10" placeholder="Cari No Transaksi/Dokumen, ruangan...">
                </div>
                @if($jumlahDraft > 0)
                    <select wire:model.live="statusFilter" class="form-input w-auto">
                        <option value="">Semua Status</option>
                        <option value="draft">Draft (belum memotong stok)</option>
                        <option value="terverifikasi">Tersimpan</option>
                    </select>
                @endif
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
                            <th>No Transaksi</th>
                            <th>Ruangan Tujuan</th>
                            <th>Penerima</th>
                            <th class="text-center">Item</th>
                            <th class="text-right">Nilai</th>
                            <th class="text-center w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $p)
                            <tr class="hover:bg-black/5 transition-colors">
                                <td class="text-slate-700">
                                    <span class="text-sm font-medium font-mono">{{ $p->no_transaksi }}</span><br>
                                    <span class="text-xs text-slate-500">{{ $p->created_at?->format('d/m/Y') }}</span>
                                    @if($p->status === 'draft') <span class="badge-warning" title="Belum memotong stok; buka lalu Simpan">Draft</span> @endif
                                </td>
                                <td class="text-slate-700 text-xs">{{ $p->ruangan?->nama }}</td>
                                <td class="text-slate-700 text-xs">{{ $p->penerima?->nama }}</td>
                                <td class="text-center text-xs text-slate-700">{{ $p->item_count }}</td>
                                <td class="text-right font-mono text-slate-800">Rp {{ number_format($p->total_nilai, 0, ',', '.') }}</td>
                                <td>
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if($this->izinkan('boleh_ubah'))
                                            <button wire:click="edit({{ $p->id }})" class="p-1.5 rounded bg-blue-500/10 text-blue-500 hover:bg-blue-500/20 transition-colors" title="Ubah">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>
                                        @else
                                            <button wire:click="edit({{ $p->id }})" class="btn-ghost !py-1.5 !px-2.5 text-xs">Lihat</button>
                                        @endif
                                        @if($this->izinkan('boleh_hapus'))
                                            <button @click="confirmHapus('Hapus Pemakaian ' + @js($p->no_transaksi) + '? Stok akan dikembalikan.').then(ok => ok && $wire.call('delete', {{ $p->id }}))" class="p-1.5 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors" title="Hapus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-slate-500 text-sm py-8">Belum ada Pemakaian Barang di tahun {{ $tahunAnggaran }}. Klik "Tambah Pemakaian" utk mulai.</td></tr>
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
            @php $terkunci = $itemEdit && ($alasanKunci || ! $this->izinkan('boleh_ubah')); @endphp
            <div class="px-6 py-4 flex items-center gap-3 rounded-t-xl bg-gradient-to-r from-primary to-primary-hover">
                <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-white leading-tight">{{ $terkunci ? 'Detail' : ($editId ? 'Ubah' : 'Tambah') }} Pemakaian Barang</h3>
                    <p class="text-xs text-white/75 leading-tight">{{ $terkunci ? $itemEdit->no_transaksi . ' -- ' . ($alasanKunci ?? 'hanya lihat') : 'Stok langsung berkurang saat disimpan' }}</p>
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

                        @if(! $terkunci && ! $tambahBarangOpen)
                            <button type="button" wire:click="$set('tambahBarangOpen', true)" class="mb-2 text-xs font-semibold text-primary hover:underline">+ Tambah barang lain</button>
                        @endif
                        @if(! $terkunci && $tambahBarangOpen)
                            <div class="border border-bg-elevated rounded-lg p-3 space-y-3">
                                <div>
                                    <label class="text-[11px] text-slate-500">Barang (hanya yang ada stok)</label>
                                    <div wire:key="pemakaian-barang-{{ $barangList->count() }}-{{ $barangId }}">
                                        <x-searchable-select
                                            wire-model="barangId"
                                            :options="$barangList"
                                            placeholder="Cari & pilih barang"
                                            :selected-label="$barangList->firstWhere('id', (int) $barangId)?->nama"
                                            empty-text="Tidak ada barang dengan stok tersedia di OPD/UPT ini." />
                                    </div>
                                    @error('barangId') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <div class="grid grid-cols-[6rem_minmax(0,1fr)_auto] items-end gap-2">
                                    <div>
                                        <label class="text-[11px] text-slate-500">Kuantitas</label>
                                        <input type="number" step="0.01" min="0" @if($barangId) max="{{ $saldo->get((int) $barangId)?->qty }}" @endif wire:model="kuantitasBaru" wire:keydown.enter.prevent="tambahItemKeStaging" class="form-input">
                                    </div>
                                    <div>
                                        <label class="text-[11px] text-slate-500">Harga</label>
                                        <x-input-rupiah model="hargaBaru" />
                                        @error('hargaBaru') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                    <button type="button" wire:click="tambahItemKeStaging" class="btn-primary whitespace-nowrap" wire:loading.attr="disabled" wire:target="tambahItemKeStaging">
                                        <x-spinner target="tambahItemKeStaging" class="w-4 h-4" />
                                        <span wire:loading.remove wire:target="tambahItemKeStaging">+ Daftar</span>
                                    </button>
                                </div>
                                @if($barangId && $saldo->get((int) $barangId))
                                    <div wire:key="pemakaian-saldo-{{ $barangId }}" data-saldo="{{ $saldo->get((int) $barangId)->qty }}" x-data class="grid grid-cols-2 gap-2">
                                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-emerald-700">
                                            <span class="block text-xs font-semibold">Saldo tersedia</span>
                                            <span class="font-mono text-base font-bold">{{ rtrim(rtrim(number_format($saldo->get((int) $barangId)->qty, 2, ',', '.'), '0'), ',') }} {{ $saldo->get((int) $barangId)->satuan }}</span>
                                        </div>
                                        <div class="rounded-lg border px-3 py-2" :class="Number($root.dataset.saldo) - Number($wire.kuantitasBaru || 0) < 0 ? 'border-red-200 bg-red-50 text-red-700' : 'border-slate-200 bg-slate-100 text-slate-700'">
                                            <span class="block text-xs font-semibold">Saldo sesudah dipakai</span>
                                            <span class="font-mono text-base font-bold" x-text="(Number($root.dataset.saldo) - Number($wire.kuantitasBaru || 0)).toLocaleString('id-ID')"></span>
                                        </div>
                                    </div>
                                    <div x-data x-show="Number($wire.kuantitasBaru) > 0 && Number($wire.hargaBaru) > 0" x-cloak class="flex items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2">
                                    <span class="text-xs font-semibold text-blue-700">Subtotal</span>
                                    <span class="font-mono text-base font-bold text-blue-700" x-text="'Rp ' + Math.round(Number($wire.kuantitasBaru || 0) * Number($wire.hargaBaru || 0)).toLocaleString('id-ID')"></span>
                                </div>
                                @endif
                                @error('kuantitasBaru') <span class="text-xs text-red-400 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="{{ $terkunci || ! $tambahBarangOpen ? '' : 'mt-3' }} divide-y divide-bg-elevated rounded-lg border border-bg-elevated max-h-72 overflow-y-auto">
                            @forelse($itemDipilih as $i => $it)
                                <div class="p-3" wire:key="pakai-item-{{ $it['barangId'] }}-{{ $i }}" data-saldo="{{ $saldo->get($it['barangId'])?->qty ?? 0 }}"
                                    x-data="{
                                        ubah: false,
                                        salah: '',
                                        selesai() {
                                            const n = Number($wire.itemDipilih[{{ $i }}].kuantitas);
                                            const saldo = Number($root.dataset.saldo);
                                            this.salah = ! (n > 0) ? 'Kuantitas harus lebih dari 0.' : (n > saldo ? 'Melebihi saldo (' + saldo.toLocaleString('id-ID') + ').' : '');
                                            if (! this.salah) this.ubah = false;
                                        },
                                    }">
                                    <div class="flex items-start gap-3">
                                        <p class="flex-1 min-w-0 text-sm font-medium text-slate-800">{{ $it['nama'] }}</p>
                                        <span class="text-sm rounded-md bg-blue-50 px-2 py-0.5 font-mono font-semibold text-blue-700 whitespace-nowrap" x-text="'Rp ' + Math.round(Math.max(Number($wire.itemDipilih[{{ $i }}]?.kuantitas) || 0, 0) * Number($wire.itemDipilih[{{ $i }}]?.harga || 0)).toLocaleString('id-ID')">Rp {{ number_format($it['subtotal'], 0, ',', '.') }}</span>
                                        @unless($terkunci)
                                                <button type="button" x-show="! ubah" @click="ubah = true; $nextTick(() => $refs.jumlah.select())" class="p-1 rounded bg-blue-500/10 text-blue-500 hover:bg-blue-500/20 transition-colors shrink-0" title="Ubah jumlah">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                </button>
                                            <button type="button" wire:click="hapusItemDariStaging({{ $i }})" class="p-1 rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors shrink-0" title="Hapus">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        @endunless
                                    </div>
                                    <div class="mt-1.5 flex items-center gap-2 text-xs text-slate-500">
                                        @if($terkunci)
                                            <span class="font-semibold text-slate-700">{{ rtrim(rtrim(number_format((float) $it['kuantitas'], 2, ',', '.'), '0'), ',') }}</span>
                                        @else
                                            <span x-show="! ubah" class="font-semibold text-slate-700" x-text="Number($wire.itemDipilih[{{ $i }}]?.kuantitas || 0).toLocaleString('id-ID')">{{ rtrim(rtrim(number_format((float) $it['kuantitas'], 2, ',', '.'), '0'), ',') }}</span>
                                            <input x-ref="jumlah" x-show="ubah" x-cloak type="number" step="0.01" min="0" wire:model="itemDipilih.{{ $i }}.kuantitas" @keydown.enter.prevent="selesai()" class="form-input !w-20 !py-1 !px-2 text-sm">
                                            <button type="button" x-show="ubah" x-cloak @click="selesai()" class="rounded-lg bg-primary/10 px-2.5 py-1 font-semibold text-primary hover:bg-primary/20">OK</button>
                                        @endif
                                        <span>{{ $it['satuan'] }} × Rp {{ number_format($it['harga'], 0, ',', '.') }}</span>
                                        @unless($terkunci)
                                            <span class="ml-auto whitespace-nowrap rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">Saldo {{ rtrim(rtrim(number_format($saldo->get($it['barangId'])?->qty ?? 0, 2, ',', '.'), '0'), ',') }}</span>
                                        @endunless
                                    </div>
                                    <span x-show="salah" x-cloak x-text="salah" class="text-xs text-red-400 mt-1 block"></span>
                                    @error('itemDipilih.'.$i.'.kuantitas') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            @empty
                                <div class="text-center text-slate-500 text-sm py-6">Belum ada barang ditambahkan.</div>
                            @endforelse
                        </div>
                        @if(! empty($itemDipilih))
                            <div class="p-3 flex justify-between items-center bg-blue-50 rounded-b-lg border border-t-0 border-blue-200 -mt-3">
                                <span class="text-sm font-semibold text-slate-700">Total Nilai</span>
                                <span x-data class="text-base font-mono font-bold text-blue-700" x-text="'Rp ' + Math.round(Object.values($wire.itemDipilih || {}).reduce((j, b) => j + Math.max(Number(b.kuantitas) || 0, 0) * Number(b.harga || 0), 0)).toLocaleString('id-ID')">Rp {{ number_format($totalDipilih, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                </div>
                @error('daftarBarang') <p class="px-6 py-2 text-sm text-red-500 bg-red-50 border-t border-red-100">{{ $message }}</p> @enderror
                <div class="px-6 py-4 border-t border-bg-elevated flex justify-end gap-3 bg-slate-50 rounded-b-xl">
                    <button type="button" @click="show = false" class="btn-ghost">{{ $terkunci ? 'Tutup' : 'Batal' }}</button>
                    @unless($terkunci)
                        <button type="submit" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="store">
                            <x-spinner target="store" />
                            <span wire:loading.remove wire:target="store">{{ $editId ? 'Simpan Perubahan' : 'Simpan' }}</span>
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
