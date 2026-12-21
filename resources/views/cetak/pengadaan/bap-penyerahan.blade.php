<h1>BERITA ACARA PENYERAHAN BARANG</h1>
<p class="nomor" style="text-align:center">Nomor : {{ $pesanan->no_bapeb }}</p>
<p>{{ $tglHuruf($pesanan->tgl_bapeb) }}, yang bertanda tangan dibawah ini. Berdasarkan Surat Keputusan Bupati Padang Lawas Utara, {{ $skPb }} tentang Pengangkatan Pengurus Barang pada {{ $namaUnit }} Kabupaten Padang Lawas Utara Tahun Anggaran {{ $tahun }}, telah memeriksa barang dengan teliti:</p>
@include('cetak.pengadaan.bagian.pengurus')
<p>Sesuai dengan Berita Acara Serah Terima Barang No: {{ $pesanan->no_bastb }} Tanggal {{ $tgl($pesanan->tgl_bastb) }} telah menyerahkan kepada:</p>
<table class="info">
    <tr><td style="width:32%">Nama</td><td style="width:3%">:</td><td>{{ $pesanan->pptk?->nama }}</td></tr>
    <tr><td>NIP</td><td>:</td><td>{{ $pesanan->pptk?->nip }}</td></tr>
    <tr><td>Jabatan</td><td>:</td><td>{{ $jabatanPptk }}</td></tr>
</table>
<p>Barang yang diserahkan telah diterima dengan baik, dengan barang sebagai berikut:</p>
@include('cetak.pengadaan.bagian.barang-huruf')
<table class="ttd">
    <tr>
        <td></td>
        <td>{{ $tempat }}, {{ $tgl($pesanan->tgl_bapeb) }}</td>
    </tr>
    <tr>
        <td>Yang Menerima,<br>{{ $jabatanPptk }}</td>
        <td>Yang Menyerahkan,<br>Pengurus Barang</td>
    </tr>
    <tr><td class="ruang"></td><td></td></tr>
    <tr>
        <td><u class="nama">{{ $ttd($pesanan->pptk?->nama ?? $titik) }}</u><br>NIP. {{ $pesanan->pptk?->nip }}</td>
        <td><u class="nama">{{ $ttd($namaPb) }}</u><br>NIP. {{ $nipPb }}</td>
    </tr>
</table>
