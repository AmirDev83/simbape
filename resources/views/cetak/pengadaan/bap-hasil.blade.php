<h1>BERITA ACARA PENERIMAAN HASIL PEKERJAAN</h1>
<p class="nomor" style="text-align:center">Nomor : {{ $pesanan->no_baphp }}</p>
<p>{{ $tglHuruf($pesanan->tgl_baphp) }}, bertanda tangan dibawah ini</p>
@include('cetak.pengadaan.bagian.pengurus')
<p>Berdasarkan Surat Keputusan Bupati Padang Lawas Utara, {{ $skPb }} tentang Pengangkatan Pengurus Barang pada {{ $namaUnit }} Kabupaten Padang Lawas Utara Tahun Anggaran {{ $tahun }}, telah memeriksa barang dengan teliti sesuai dengan daftar berikut ini:</p>
@include('cetak.pengadaan.bagian.barang-huruf')
<table class="ttd">
    <tr>
        <td style="width:36%"></td>
        <td style="width:64%">{{ $tempat }}, {{ $tgl($pesanan->tgl_baphp) }}</td>
    </tr>
    <tr>
        <td>Penyedia Barang</td>
        <td>PANITIA PENERIMA HASIL PEKERJAAN</td>
    </tr>
    <tr>
        <td><div class="ruang"></div><u class="nama">{{ $ttd($penyedia) }}</u></td>
        <td>
            <table class="panitia">
                @forelse($panitia as $a)
                    <tr>
                        <td class="no">{{ $loop->iteration }}.</td>
                        <td class="orang">{{ $ttd($a->nama) }}<br><span>{{ ucfirst($a->jabatan_panitia) }}</span></td>
                        <td class="paraf">....................</td>
                    </tr>
                @empty
                    <tr><td style="padding-top:30px">{{ $titik }}</td></tr>
                @endforelse
            </table>
        </td>
    </tr>
</table>
