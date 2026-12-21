{{-- Susunan dan ukuran mengikuti template kwitansi siDoPerjadin (A5 mendatar). --}}
@php
    $total = (int) round($pesanan->item->sum('subtotal'));
    $upt = (bool) $pesanan->unit_kerja_id;
    $barang = $pesanan->item->map(fn ($i) => $i->barang?->nama)->filter()->unique()->values();
    // Dibatasi supaya kwitansi tetap satu halaman.
    $barangUntuk = $barang->take(6)->implode(', ') . ($barang->count() > 6 ? ' dan ' . ($barang->count() - 6) . ' barang lainnya' : '');
    $jabatanBendahara = $pejabat?->bendahara_jabatan ?: \App\Models\DataPengurusPekerjaan::jabatanBawaan('bendahara', $namaUnit, $upt);
    $lambang = public_path('images/lambang-palas.jpg');
    $alamatUnit = trim(implode(' - ', array_filter([$pesanan->opd->alamat, $pesanan->opd->telepon ? 'Telp. ' . $pesanan->opd->telepon : null])));
@endphp
<div class="kw">
    <table class="kw-atas">
        <tr>
            <td style="width:61%">
                <table class="kw-kop">
                    <tr>
                        <td style="width:19mm; height:22mm">
                            @if(is_file($lambang))
                                <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents($lambang)) }}" style="height:18mm">
                            @endif
                        </td>
                        <td>
                            <div style="font-size:10pt">PEMERINTAH KABUPATEN PADANG LAWAS UTARA</div>
                            @if($upt)
                                <div style="font-size:10pt">{{ mb_strtoupper($pesanan->opd->nama) }}</div>
                            @endif
                            <div style="font-size:11pt">{{ mb_strtoupper($namaUnit) }}</div>
                            @if($alamatUnit && ! $upt)
                                <div class="alamat">{{ $alamatUnit }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width:39%">
                <table class="kw-info" style="margin-top:4mm">
                    <tr><td style="width:19mm">No. BKU</td><td style="width:2mm">:</td><td>{{ $pesanan->no_bku }}</td></tr>
                    <tr><td>Tanggal</td><td>:</td><td>{{ $pesanan->tgl_bku ? $tgl($pesanan->tgl_bku) : '' }}</td></tr>
                    <tr><td>Kode Rek.</td><td>:</td><td>{{ $rka?->kodeAnggaran?->kode ?: '-' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="kw-judul">KWITANSI / TANDA PEMBAYARAN</div>

    <table class="kw-isi">
        <tr><td style="width:40mm">Sudah terima dari</td><td style="width:4mm">:</td><td>{{ mb_strtoupper($jabatanBendahara) }}</td></tr>
        <tr><td>Uang banyaknya</td><td>:</td><td><b>Rp. {{ $rp($total) }},00</b></td></tr>
        <tr><td>Untuk Pembayaran</td><td>:</td><td>Pembayaran belanja {{ $barangUntuk }} pada Sub Kegiatan {{ $sub?->nama }} sesuai Surat Pesanan Nomor {{ $pesanan->no_pesanan }} tanggal {{ $tgl($pesanan->tgl_pesanan) }}</td></tr>
        <tr><td>Terbilang</td><td>:</td><td><i>{{ ucwords(\App\Support\DokumenPengadaan::terbilang($total)) }} Rupiah</i></td></tr>
    </table>

    <table class="kw-ttd">
        <tr><td style="width:35%"></td><td style="width:37%"></td><td style="width:28%">{{ $tempat }}, {{ $pesanan->tgl_bku ? $tgl($pesanan->tgl_bku) : '.................... ' . $pesanan->tgl_pesanan?->format('Y') }}</td></tr>
        <tr>
            <td>Diketahui Oleh:<br>{{ $upt ? 'KUASA PENGGUNA ANGGARAN' : 'PENGGUNA ANGGARAN' }}</td>
            <td>Dibayarkan Oleh:<br>BENDAHARA PENGELUARAN{{ $upt ? ' PEMBANTU' : '' }}</td>
            <td>Yang Menerima,</td>
        </tr>
        <tr><td class="ruang"></td><td></td><td></td></tr>
        <tr>
            <td><u>{{ $ttd($pejabat?->pimpinan?->nama ?? $titik) }}</u><br>NIP. {{ $pejabat?->pimpinan?->nip }}</td>
            <td><u>{{ $ttd($pejabat?->bendahara?->nama ?? $titik) }}</u><br>NIP. {{ $pejabat?->bendahara?->nip }}</td>
            <td><u>{{ $ttd($penyedia) }}</u>@if($rekanan?->nama_direktur)<br>{{ $rekanan->nama_perusahaan }}@endif</td>
        </tr>
    </table>
</div>
