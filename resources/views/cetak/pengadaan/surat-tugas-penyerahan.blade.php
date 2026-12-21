<h1>SURAT TUGAS</h1>
<p class="nomor" style="text-align:center">Nomor : {{ $pesanan->no_surat_tugas_penyerahan ?: '..............................' }}</p>
<p>Berdasarkan Surat Keputusan Bupati Padang Lawas Utara {{ $skPb }} tentang Pengangkatan Pengurus Barang pada {{ $namaUnit }} Kabupaten Padang Lawas Utara Tahun Anggaran {{ $tahun }}, dengan ini diperintahkan kepada:</p>
@include('cetak.pengadaan.bagian.pengurus')
<p>Untuk menyerahkan barang-barang berupa:</p>
@include('cetak.pengadaan.bagian.barang-ringkas')
<table class="ttd">
    <tr>
        <td style="width:34%"></td>
        <td style="width:66%">{{ $tempat }}, {{ $tgl($pesanan->tgl_bastb ?? $pesanan->tgl_baphp) }}<br>{{ $judulPa }}<br>Selaku {{ $selakuPa }}<div class="ruang"></div><u class="nama">{{ $ttd($pa?->pegawai?->nama ?? $titik) }}</u></td>
    </tr>
</table>
