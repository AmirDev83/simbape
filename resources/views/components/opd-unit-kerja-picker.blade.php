@props(['istimewa', 'opd'])

{{-- OPD/UPT dipilih di bar atas (Shared\OpdAktif). Di halaman hanya tersisa petunjuk bila belum dipilih. --}}
@if($istimewa && ! $opd)
    <div class="card-simbape p-8 mb-4 text-center text-sm text-slate-500">Pilih <b>OPD</b> di bar atas, di samping tombol Ganti Modul.</div>
@endif
