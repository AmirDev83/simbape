<table class="info">
    <tr><td style="width:32%">Program</td><td style="width:3%">:</td><td>{{ $sub?->kegiatan?->program?->nama }}</td></tr>
    <tr><td>Kegiatan</td><td>:</td><td>{{ $sub?->kegiatan?->nama }}</td></tr>
    <tr><td>Sub Kegiatan</td><td>:</td><td>{{ $sub?->nama }}</td></tr>
</table>
<p>Saya yang bertanda tangan dibawah ini</p>
<table class="info">
    <tr><td style="width:32%">Nama</td><td style="width:3%">:</td><td>{{ $rekanan?->nama_direktur }}</td></tr>
    <tr><td>Jabatan</td><td>:</td><td><br>Bertindak untuk dan atas nama {{ $rekanan?->nama_perusahaan }}</td></tr>
    <tr><td>Alamat</td><td>:</td><td>{{ $rekanan?->alamat ?: $rekanan?->kabupaten_kota }}</td></tr>
    <tr><td>Telp Fax</td><td>:</td><td>{{ $rekanan?->no_telp_fax }}</td></tr>
    <tr><td>E-mail</td><td>:</td><td></td></tr>
</table>
<p>Dengan ini menyatakan dengan sebenarnya bahwa saya/perusahaan dalam pelaksanaan pekerjaan-pekerjaan yang dipercayakan kepada kami pelaksanaanya akan kami laksanakan dengan sebaik-baiknya sesuai dengan Order Pembelian Barang Nomor <b>{{ $pesanan->no_pesanan }}</b> Tanggal <b>{{ $tgl($pesanan->tgl_pesanan) }}</b>.</p>
<p>Apabila kami tidak mampu melaksanakan pekerjaan sesuai dengan ketentuan diatas, maka kami bersedia dikenakan sanksi sesuai peraturan yang berlaku.</p>
<table class="ttd">
    <tr>
        <td style="width:34%"></td>
        <td style="width:66%">{{ mb_strtoupper($tempat) }}, {{ $tgl($pesanan->tgl_spmk) }}<br>{{ $rekanan?->nama_perusahaan }}<div class="ruang"></div><u class="nama">{{ $ttd($penyedia) }}</u></td>
    </tr>
</table>
