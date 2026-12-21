@props(['model', 'maksMb' => 10, 'tersimpanUrl' => null, 'tersimpanNama' => null, 'terkunci' => false, 'buka' => 'isModalOpen'])

{{-- Unggah 1 berkas PDF: ditolak di browser bila salah jenis/terlalu besar (dengan alasannya),
     ada bilah kemajuan, dan keadaan direset tiap form ditutup. --}}
<div x-data="{
        nama: '', status: '', persen: 0, galat: '',
        pilih(input) {
            const berkas = input.files[0];
            input.value = '';
            if (! berkas) return;
            this.galat = '';
            if (! /\.pdf$/i.test(berkas.name)) this.galat = berkas.name + ' bukan berkas PDF.';
            else if (berkas.size > {{ $maksMb }} * 1048576) this.galat = 'Ukuran berkas ' + (berkas.size / 1048576).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' MB, melebihi batas {{ $maksMb }} MB.';
            if (this.galat) { this.nama = ''; this.status = ''; $wire.set('{{ $model }}', null, false); return; }
            this.nama = berkas.name; this.status = 'unggah'; this.persen = 0;
            $wire.upload('{{ $model }}', berkas,
                () => { this.status = 'selesai'; },
                () => { this.status = ''; this.nama = ''; this.galat = 'Unggah gagal. Periksa koneksi, lalu pilih berkas lagi.'; },
                (e) => { this.persen = e.detail.progress; });
        },
     }"
     x-effect="if (! $wire.{{ $buka }}) { nama = ''; status = ''; galat = ''; }">
    <div class="flex items-center gap-2 p-2.5 rounded-lg border"
         :class="galat ? 'border-red-300 bg-red-50' : (status === 'selesai' ? 'border-emerald-300 bg-emerald-50' : 'border-bg-elevated bg-slate-50')">
        <svg x-show="status !== 'unggah'" class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
        <svg x-show="status === 'unggah'" x-cloak class="w-4 h-4 animate-spin text-primary shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
        <div class="flex-1 min-w-0 text-sm">
            <span x-show="nama" x-cloak x-text="nama" class="block truncate text-slate-700"></span>
            @if($tersimpanUrl)
                <a x-show="! nama" href="{{ $tersimpanUrl }}" target="_blank" class="block truncate text-primary hover:underline">{{ $tersimpanNama }}</a>
            @else
                <span x-show="! nama" class="italic text-slate-500">Belum ada dokumen</span>
            @endif
        </div>
        @unless($terkunci)
            <button type="button" class="btn-ghost text-xs shrink-0 !py-1.5 !px-3" :disabled="status === 'unggah'" @click="$refs.berkas.click()">Pilih File</button>
            <input type="file" x-ref="berkas" accept="application/pdf" class="hidden" @change="pilih($event.target)">
        @endunless
    </div>
    <div x-show="status === 'unggah'" x-cloak class="mt-1">
        <div class="h-1.5 overflow-hidden rounded-full bg-slate-200"><div class="h-full bg-primary transition-all" :style="'width:' + persen + '%'"></div></div>
        <p class="mt-1 text-xs text-primary">Mengunggah <span x-text="persen"></span>%...</p>
    </div>
    <p x-show="status === 'selesai'" x-cloak class="mt-1 text-xs font-semibold text-emerald-700">Berkas terunggah.</p>
    <p x-show="galat" x-cloak x-text="galat" class="mt-1 text-xs font-semibold text-red-600"></p>
    @error($model) <span x-show="! galat && status !== 'unggah'" class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
    @unless($terkunci)
        <p class="mt-1 text-[11px] text-slate-500">PDF, paling besar {{ $maksMb }} MB.</p>
    @endunless
</div>
