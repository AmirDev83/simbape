<h1>SURAT PESANAN (SP)</h1>
<table class="info">
    <tr><td style="width:32%">Nomor</td><td style="width:3%">:</td><td>{{ $pesanan->no_pesanan }}</td></tr>
    <tr><td>Tanggal</td><td>:</td><td>{{ $tgl($pesanan->tgl_pesanan) }}</td></tr>
    <tr><td>Kepada Yth</td><td>:</td><td>{{ collect([$rekanan?->nama_direktur, $rekanan?->nama_perusahaan])->filter()->unique()->implode(' — ') }}</td></tr>
    <tr><td>Alamat</td><td>:</td><td>{{ $rekanan?->alamat ?: $rekanan?->kabupaten_kota }}</td></tr>
    <tr><td>Untuk Keperluan</td><td>:</td><td>{{ $namaUnit }}</td></tr>
    <tr><td>Kegiatan</td><td>:</td><td>{{ $sub?->kegiatan?->nama }}</td></tr>
    <tr><td>Sub Kegiatan</td><td>:</td><td>{{ $sub?->nama }}</td></tr>
</table>
@include('cetak.pengadaan.bagian.barang-ringkas')
<table class="ttd">
    <tr>
        <td style="width:34%"></td>
        <td style="width:66%">Yang Mengorder Barang:<br>{{ $judulPa }}<br>Selaku {{ $selakuPa }}<div class="ruang"></div><u class="nama">{{ $ttd($pa?->pegawai?->nama ?? $titik) }}</u></td>
    </tr>
</table>
