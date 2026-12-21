<h1>SURAT PEMBELIAN</h1>
<table class="info">
    <tr><td style="width:32%">Nomor</td><td style="width:3%">:</td><td>{{ $pesanan->no_pembelian }}</td></tr>
    <tr><td>Tanggal</td><td>:</td><td>{{ $tgl($pesanan->tgl_pembelian) }}</td></tr>
    <tr><td>Kepada Yth</td><td>:</td><td>{{ collect([$rekanan?->nama_direktur, $rekanan?->nama_perusahaan])->filter()->unique()->implode(' — ') }}</td></tr>
    <tr><td>Alamat</td><td>:</td><td>{{ $rekanan?->alamat ?: $rekanan?->kabupaten_kota }}</td></tr>
    <tr><td>Untuk Keperluan</td><td>:</td><td>{{ $namaUnit }}</td></tr>
    <tr><td>Kegiatan</td><td>:</td><td>{{ $sub?->kegiatan?->nama }}</td></tr>
</table>
<table class="barang">
    <thead>
        <tr><th>NO</th><th>VOLUME</th><th>SATUAN</th><th>NAMA BARANG</th><th>HARGA SATUAN</th><th>JUMLAH HARGA PEROLEHAN</th></tr>
    </thead>
    <tbody>
        @foreach($pesanan->item as $item)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td class="tengah">{{ $qty($item->kuantitas) }}</td>
                <td class="tengah">{{ $item->barang?->satuan }}</td>
                <td>{{ $item->barang?->nama }}</td>
                <td class="kanan">{{ $rp($item->harga_satuan) }}</td>
                <td class="kanan">{{ $rp($item->subtotal) }}</td>
            </tr>
        @endforeach
        <tr><td colspan="5" class="kanan"><b>JUMLAH</b></td><td class="kanan"><b>{{ $rp($pesanan->item->sum('subtotal')) }}</b></td></tr>
    </tbody>
</table>
<table class="ttd">
    <tr>
        <td style="width:34%"></td>
        <td style="width:66%">{{ $judulPa }}<br>Selaku {{ $selakuPa }}<div class="ruang"></div><u class="nama">{{ $ttd($pa?->pegawai?->nama ?? $titik) }}</u></td>
    </tr>
</table>
