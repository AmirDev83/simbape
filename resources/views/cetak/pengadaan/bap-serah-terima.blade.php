<h1>BERITA ACARA SERAH TERIMA BARANG/PEKERJAAN</h1>
<p class="nomor" style="text-align:center">Nomor : {{ $pesanan->no_bastb }}</p>
<p>{{ $tglHuruf($pesanan->tgl_bastb) }}, yang bertanda tangan dibawah ini</p>
@include('cetak.pengadaan.bagian.pengurus')
<p>Sesuai dengan Surat Pembelian {{ $pesanan->no_pembelian }} Tanggal {{ $tgl($pesanan->tgl_pembelian) }} telah menerima barang yang telah diserahkan oleh rekanan sebagaimana daftar.</p>
<p>Daftar Barang yang diterima sebagai berikut:</p>
<table class="barang">
    <thead>
        <tr><th>NO</th><th>NAMA BARANG/PEKERJAAN</th><th>VOLUME/ SATUAN</th><th>HARGA SATUAN</th><th>NILAI PEROLEHAN</th><th>KET</th></tr>
    </thead>
    <tbody>
        @foreach($pesanan->item as $item)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ $item->barang?->nama }}</td>
                <td>{{ $qty($item->kuantitas) }} {{ $item->barang?->satuan }}</td>
                <td class="kanan">{{ $rp($item->harga_satuan) }}</td>
                <td class="kanan">{{ $rp($item->subtotal) }}</td>
                <td></td>
            </tr>
        @endforeach
    </tbody>
</table>
<p>Demikian Berita Acara ini dibuat, untuk dipergunakan sebagaimana mestinya.</p>
<table class="ttd">
    <tr>
        <td>Yang Menyerahkan,<br>Penyedia Barang</td>
        <td>Yang Menerima,<br>Pengurus Barang</td>
    </tr>
    <tr><td class="ruang"></td><td></td></tr>
    <tr>
        <td><u class="nama">{{ $ttd($penyedia) }}</u></td>
        <td><u class="nama">{{ $ttd($namaPb) }}</u><br>NIP. {{ $nipPb }}</td>
    </tr>
</table>
