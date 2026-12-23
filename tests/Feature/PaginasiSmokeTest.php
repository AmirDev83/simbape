<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Livewire\Livewire;
use Tests\TestCase;

class PaginasiSmokeTest extends TestCase
{
    public static function komponen(): array
    {
        $d = [];
        foreach (['Administrator\Level','Administrator\LogAktivitas','Administrator\Menu','Administrator\Modul','Administrator\Opd','Administrator\Pegawai','Administrator\Pengaturan','Administrator\Pengguna','Administrator\Pengumuman','Administrator\SumberDana','Administrator\UnitKerja','Persediaan\Barang','Persediaan\BeritaAcaraStokOpname','Persediaan\DataPegawai','Persediaan\JenisBarang','Persediaan\KodeAnggaranOld','Persediaan\KodeAnggaran','Persediaan\PemakaianBarang','Persediaan\PenerimaanHibah','Persediaan\Pengadaan','Persediaan\Rekanan','Persediaan\RencanaAnggaran','Persediaan\Ruangan'] as $n) {
            $d[$n] = ["App\\Livewire\\$n\\Index"];
        }
        $d['RA\Riwayat'] = ['App\Livewire\Persediaan\RencanaAnggaran\Riwayat'];
        return $d;
    }

    /** @dataProvider komponen */
    public function test_perpage(string $kelas): void
    {
        $user = Pengguna::whereHas('level', fn ($q) => $q->where('tipe_scope', 'bypass_total'))->firstOrFail();
        $this->actingAs($user);
        session(['active_module' => 'persediaan', 'active_year' => 2026]);
        $t = Livewire::test($kelas)->assertOk(); if (str_ends_with($kelas, "Opd\\Index")) { $t->assertSee("Baris")->assertSee("dari"); }
        $this->assertSame(25, $t->get('perPage'));
        foreach ([50, 100] as $n) { $t->set('perPage', $n)->assertOk(); $this->assertSame($n, $t->get('perPage')); }
        $t->set('perPage', 7); $this->assertSame(25, $t->get('perPage'));
        $t->call('gotoPage', 2)->set('perPage', 10);
        $this->assertSame(1, $t->instance()->getPage());
    }
}
