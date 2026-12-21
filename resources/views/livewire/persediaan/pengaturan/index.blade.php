<div>
    <div class="mb-6">
        <h2 class="page-title">Kop Surat Instansi</h2>
        <p class="page-subtitle">Data kantor, kop surat, dan format nomor dokumen. Nama & kode instansi berasal dari apisimak.</p>
    </div>

    @if($istimewa && ! $opd)
        <div class="card-simbape"><p class="text-sm text-slate-500 text-center py-6">Pilih <b>OPD</b> di bar atas untuk mengatur kantor dan kop suratnya.</p></div>
    @endif

    {{-- Kiri: data kantor OPD. Kanan: kop surat. User UPT hanya punya kop surat. --}}
    <div class="grid gap-4 items-start {{ $terkunciUpt ? 'max-w-2xl' : 'lg:grid-cols-2' }}">
        @if(! $terkunciUpt && $opd)
            <div class="card-simbape">
                <h3 class="text-base font-bold text-slate-800">Data Kantor OPD</h3>
                <p class="text-sm font-semibold text-slate-600 mt-1">{{ $opd->kode }} -- {{ $opd->nama }}</p>

                <div class="space-y-4 mt-4">
                    <div>
                        <label class="form-label">No. Telepon</label>
                        <input type="text" wire:model="telepon" class="form-input" placeholder="contoh: 0636-123456">
                        @error('telepon') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="form-label">Alamat</label>
                        <textarea wire:model="alamat" class="form-input min-h-[80px]" placeholder="Alamat lengkap kantor OPD..."></textarea>
                        @error('alamat') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                @if($this->izinkan('boleh_ubah'))
                    <div class="mt-5 flex justify-end">
                        <button wire:click="simpan" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpan">
                            <x-spinner target="simpan" />
                            <span wire:loading.remove wire:target="simpan">Simpan</span>
                            <span wire:loading wire:target="simpan">Menyimpan...</span>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        @if($sasaran)
            <div class="card-simbape" wire:key="kop-{{ $sasaran[0] }}-{{ $sasaran[1] ?? 'opd' }}">
                <h3 class="text-base font-bold text-slate-800">Kop Surat</h3>
                <p class="text-sm font-semibold text-slate-600 mt-1">{{ $namaPemilikKop }}</p>

                <div class="relative">
                <div wire:loading.flex wire:target="fileKop, hapusKop" class="absolute inset-0 z-10 flex-col items-center justify-center gap-2 rounded-lg bg-white/90 text-sm font-medium text-slate-600">
                    <x-spinner target="fileKop, hapusKop" class="w-8 h-8 text-primary" />
                    <span wire:loading wire:target="fileKop">Memproses kop surat, mohon tunggu...</span>
                    <span wire:loading wire:target="hapusKop">Menghapus...</span>
                </div>
                @if($kop)
                    <div class="mt-4 rounded-lg border border-bg-elevated bg-white p-3">
                        <img src="{{ $kopPratinjau }}" alt="Pratinjau kop surat" class="w-full">
                    </div>
                    <p class="text-xs text-slate-500 mt-1">{{ $kop->nama_file }}</p>
                @else
                    <div class="mt-4 rounded-lg border-2 border-dashed border-slate-200 p-6 text-center text-sm text-slate-500">Belum ada kop surat.</div>
                @endif
                </div>

                <ul class="mt-3 text-sm text-slate-500 list-disc pl-5 space-y-1">
                    <li>File Word (.docx) berisi <strong>kop saja</strong>, <strong>1 halaman</strong>, maksimal 2 MB.</li>
                    <li>Surat Pernyataan Rekanan selalu tanpa kop.</li>
                    <li>Tanpa kop, bagian atas cetakan dikosongkan 5 cm.</li>
                </ul>

                <div class="mt-4 flex flex-wrap justify-end items-center gap-2">
                    @if($kop)
                        <button type="button" wire:click="unduhKop" class="btn-ghost text-sm">Unduh</button>
                        @if($this->izinkan('boleh_ubah'))
                            <button type="button" @click="confirmHapus('Hapus kop surat ini?').then(ok => ok && $wire.call('hapusKop'))" class="btn-ghost text-sm !text-red-600">Hapus</button>
                        @endif
                    @endif
                    @if($this->izinkan('boleh_ubah'))
                        <label class="btn-primary cursor-pointer inline-flex items-center gap-2" wire:loading.class="opacity-60 pointer-events-none" wire:target="fileKop">
                            <x-spinner target="fileKop" />
                            <span wire:loading.remove wire:target="fileKop">{{ $kop ? 'Ganti File' : 'Unggah File' }}</span>
                            <span wire:loading wire:target="fileKop">Memproses...</span>
                            <input type="file" wire:model="fileKop" accept=".docx" class="hidden">
                        </label>
                    @endif
                </div>
                @error('fileKop') <p class="text-sm text-red-500 mt-2">{{ $message }}</p> @enderror
            </div>
        @endif
    </div>

    @if($sasaran && $formatNomor)
        <div class="card-simbape mt-4" wire:key="nomor-{{ $sasaran[0] }}-{{ $sasaran[1] ?? 'opd' }}">
            <h3 class="text-base font-bold text-slate-800">Format Nomor Dokumen</h3>
            <p class="text-sm text-slate-500 mt-1">
                <strong>{{ '{N}' }}</strong> nomor urut, <strong>{{ '{M}' }}</strong> bulan romawi, <strong>{{ '{Y}' }}</strong> tahun.
                Nomor terisi otomatis di tiap proses dan tetap bisa diganti.
            </p>

            <div class="grid gap-4 md:grid-cols-2 mt-4">
                @foreach(\App\Support\NomorDokumen::DOKUMEN as $tahap => [$judul])
                    <div wire:key="format-{{ $tahap }}">
                        <label class="form-label">{{ $judul }}</label>
                        <input type="text" wire:model.live.debounce.500ms="formatNomor.{{ $tahap }}" class="form-input font-mono text-sm">
                        @error("formatNomor.$tahap")
                            <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span>
                        @else
                            <span class="text-xs text-slate-500 mt-1 block">Contoh: {{ \App\Support\NomorDokumen::susun($formatNomor[$tahap] ?? '', (int) ($tahap === 'surat_tugas' ? $urutTugas : $urutPesanan), date('Y')) }}</span>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="grid gap-4 md:grid-cols-2 mt-4 pt-4 border-t border-bg-elevated">
                <div>
                    <label class="form-label">Nomor urut pesanan berikutnya ({{ date('Y') }})</label>
                    <input type="number" min="1" wire:model.live.debounce.500ms="urutPesanan" class="form-input">
                    <span class="text-xs text-slate-500 mt-1 block">Dipakai bersama semua dokumen dalam satu pesanan.</span>
                    @error('urutPesanan') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Nomor urut Surat Tugas berikutnya ({{ date('Y') }})</label>
                    <input type="number" min="1" wire:model.live.debounce.500ms="urutTugas" class="form-input">
                    <span class="text-xs text-slate-500 mt-1 block">Urutan tersendiri.</span>
                    @error('urutTugas') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            @if($this->izinkan('boleh_ubah'))
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="formatBawaan" class="btn-ghost text-sm">Format bawaan</button>
                    <button type="button" wire:click="simpanNomor" class="btn-primary flex items-center gap-2" wire:loading.attr="disabled" wire:target="simpanNomor">
                        <x-spinner target="simpanNomor" />
                        <span wire:loading.remove wire:target="simpanNomor">Simpan Format</span>
                        <span wire:loading wire:target="simpanNomor">Menyimpan...</span>
                    </button>
                </div>
            @endif
        </div>
    @endif
</div>
