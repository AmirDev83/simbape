@php
    use App\Support\DokumenPengadaan as Dok;

    $rka = $pesanan->rencanaAnggaran;
    $sub = $rka?->subKegiatan;
    $rekanan = $pesanan->rekanan;
    $tgl = fn ($t) => $t?->locale('id')->translatedFormat('d F Y') ?? '....................';
    // "Senin tanggal sembilan bulan Februari tahun dua ribu dua puluh enam"
    $tglHuruf = fn ($t) => $t
        ? ucfirst($t->locale('id')->translatedFormat('l')) . ' tanggal ' . Dok::terbilang($t->day)
            . ' bulan ' . $t->locale('id')->translatedFormat('F') . ' tahun ' . Dok::terbilang($t->year)
        : '....................';
    $titik = '........................................';
    // Nama di blok tanda tangan dicetak tanpa gelar (sama dengan siDoPerjadin).
    $ttd = fn ($n) => \App\Support\Nama::tanpaGelar($n);
    $qty = fn ($n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
    $rp = fn ($n) => number_format($n, 0, ',', '.');
    $jabatanPbLengkap = $jabatanPb . ' Kabupaten Padang Lawas Utara Tahun Anggaran ' . $tahun;
    $namaPb = $pb?->pegawai?->nama ?? $titik;
    $nipPb = $pb?->pegawai?->nip ?? $titik;
    $skPb = 'Nomor ' . ($pb?->no_sk ?: '....................') . ', Tanggal ' . ($pb?->tgl_sk ? $tgl(\Illuminate\Support\Carbon::parse($pb->tgl_sk)) : '....................');
    $penyedia = $rekanan?->nama_direktur ?: ($rekanan?->nama_perusahaan ?? $titik);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }} {{ $pesanan->no_pesanan }}</title>
    <style>
        /* Ada kop unggahan: kop dicetak di atas dokumen. Tidak ada: 5 cm dikosongkan.
           Surat Pernyataan Rekanan (surat milik rekanan) SELALU 5 cm kosong tanpa
           kop (margin 10 mm + jarak 40 mm). */
        @page { margin: {{ $daftar === ['kwitansi'] ? '10mm' : ($kopGambar ? '10mm 18mm 18mm 18mm' : '50mm 18mm 18mm 18mm') }}; }
        .kop { text-align: center; margin-bottom: 6mm; }
        .ruang-kop { height: 40mm; }
        body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; }
        h1 { text-align: center; font-size: 13pt; text-decoration: underline; margin: 0; }
        .nomor { text-align: center; font-weight: bold; margin: 0 0 14px; }
        h1 + .info, h1 + p { margin-top: 16px; }
        p { margin: 10px 0; text-align: justify; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 1px 0; vertical-align: top; }
        .barang { margin-top: 10px; }
        .barang th, .barang td { border: 1px solid #000; padding: 5px 7px; }
        .barang thead { display: table-header-group; }
        .barang tr { page-break-inside: avoid; }
        .tengah { text-align: center; }
        .kanan { text-align: right; }
        .ttd { margin-top: 18px; page-break-inside: avoid; }
        .ttd td { text-align: center; font-weight: bold; vertical-align: top; width: 50%; }
        .ruang { height: 70px; }
        .ttd .nama { white-space: nowrap; }
        /* Kwitansi: ukuran A5 mendatar (210 x 148 mm, margin 10 mm) seperti siDoPerjadin.
           Di berkas gabungan (A4) dicetak di bagian atas halaman dengan ukuran sama. */
        .kw { border: 1px solid #000; width: 186mm; height: 122mm; padding: 2mm; font-size: 11pt; }
        @if($daftar !== ['kwitansi'])
        .kw { margin-left: -8mm; margin-top: {{ $kopGambar ? '0' : '-40mm' }}; }
        @endif
        .kw td { vertical-align: top; padding: 0; }
        .kw-atas > tr > td, .kw-atas > tbody > tr > td { border: 1px solid #000; }
        .kw-kop td { vertical-align: middle; text-align: center; font-weight: bold; line-height: 1.15; }
        .kw-kop .alamat { font-size: 8pt; font-weight: normal; }
        .kw-info td { padding: 0 1mm; font-size: 10pt; line-height: 1.3; }
        .kw-judul { text-align: center; font-weight: bold; margin: 5mm 0 2mm; }
        .kw-isi td { padding: 1.2mm 0; line-height: 1.15; }
        .kw-ttd { margin-top: 3mm; page-break-inside: avoid; }
        .kw-ttd td { line-height: 1.15; padding-right: 2mm; font-size: 10pt; }
        .kw-ttd .ruang { height: 17mm; }
        .panitia td { font-weight: normal; text-align: left; vertical-align: top; padding-top: 18px; }
        .panitia .no { width: 7%; }
        .panitia .orang { width: 66%; }
        .panitia .orang span { font-size: 10pt; }
        .panitia .paraf { width: 27%; text-align: right; }
        .halaman-baru { page-break-before: always; }
    </style>
</head>
<body>
    @foreach($daftar as $kode)
        <div class="{{ $loop->first ? '' : 'halaman-baru' }}">
            @if($kode === 'kwitansi')
                {{-- kwitansi punya kop buatan sendiri, tidak memakai kop unggahan --}}
            @elseif($kopGambar && $kode === 'surat-rekanan')
                <div class="ruang-kop"></div>
            @elseif($kopGambar)
                <div class="kop"><img src="{{ $kopGambar }}" style="width: {{ $kopLebar }}mm"></div>
            @endif
            @include('cetak.pengadaan.' . $kode)
        </div>
    @endforeach
</body>
</html>
