<table class="barang">
    <thead>
        <tr><th>NO</th><th>NAMA BARANG</th><th>KUANTITAS</th><th>DENGAN HURUF</th><th>SATUAN</th><th>KET</th></tr>
    </thead>
    <tbody>
        @foreach($pesanan->item as $item)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ $item->barang?->nama }}</td>
                <td class="tengah">{{ $qty($item->kuantitas) }}</td>
                <td>{{ ucwords(\App\Support\DokumenPengadaan::terbilang((int) $item->kuantitas)) }}</td>
                <td class="tengah">{{ $item->barang?->satuan }}</td>
                <td></td>
            </tr>
        @endforeach
    </tbody>
</table>
