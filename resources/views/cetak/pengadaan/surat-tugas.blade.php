<h1>SURAT TUGAS</h1>
<p class="nomor" style="text-align:center">Nomor : {{ $pesanan->no_surat_tugas }}</p>
<p>Dalam rangka serah terima hasil pekerjaan pengadaan barang dan jasa yang akan diserahkan oleh Penyedia Barang {{ $rekanan?->nama_perusahaan }}, dengan ini ditugaskan:</p>
@include('cetak.pengadaan.bagian.pengurus')
<p>Untuk melakukan pemeriksaan dan penyaluran barang pada {{ $tglHuruf($pesanan->tgl_surat_tugas) }} ({{ $tgl($pesanan->tgl_surat_tugas) }}) terhadap {{ $sub?->nama }} sebagaimana daftar berikut:</p>
@include('cetak.pengadaan.bagian.barang-ringkas')
<p>Demikian Surat Tugas ini diperbuat untuk dapat dilaksanakan dengan penuh tanggung jawab.</p>
<table class="ttd">
    <tr>
        <td style="width:34%"></td>
        <td style="width:66%">{{ $tempat }}, {{ $tgl($pesanan->tgl_surat_tugas) }}<br>{{ mb_strtoupper($selakuPa) }}<div class="ruang"></div><u class="nama">{{ $ttd($pa?->pegawai?->nama ?? $titik) }}</u></td>
    </tr>
</table>
