<table class="barang">
    <thead>
        <tr><th style="width:8%">NO</th><th style="width:15%">VOLUME</th><th style="width:17%">SATUAN</th><th>NAMA BARANG</th></tr>
    </thead>
    <tbody>
        @foreach($pesanan->item as $item)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td class="tengah">{{ $qty($item->kuantitas) }}</td>
                <td class="tengah">{{ $item->barang?->satuan }}</td>
                <td>{{ $item->barang?->nama }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
