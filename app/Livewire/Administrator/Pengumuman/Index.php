<?php

namespace App\Livewire\Administrator\Pengumuman;

use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;

/**
 * Pengumuman + Regulasi digabung jadi 1 fitur (keputusan user 2026-08-08) --
 * dibedakan lewat kolom `kategori` ('pengumuman'/'regulasi'), bukan lagi 2
 * tabel/Livewire component terpisah. Lihat migrasi
 * `2026_08_08_220001_merge_regulasi_into_pengumuman.php` & FSD §9 v3.5.
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, WithFileUploads, ChecksMenuAction;

    public $search = '';
    public $filterKategori = '';
    public $isModalOpen = false;

    public $pengumuman_id;
    public $kategori = 'pengumuman';
    public $judul;
    public $konten;
    public $gambar; // uploaded image
    public $gambarLama; // path gambar existing (edit)
    public $berkas; // uploaded file lampiran
    public $berkasLama; // path berkas existing (edit)
    public $dipublikasikan = false;

    protected $rules = [
        'kategori' => 'required|in:pengumuman,regulasi',
        'judul'   => 'required|string|max:255',
        'konten'  => 'nullable|string',
        'gambar'  => 'nullable|image|max:2048',
        'berkas'  => 'nullable|file|max:10240|mimes:pdf,doc,docx,xls,xlsx',
    ];

    public function updatingSearch() { $this->resetPage(); }
    public function updatingFilterKategori() { $this->resetPage(); }

    public function render()
    {
        $items = DB::table('pengumuman')
            ->leftJoin('pengguna', 'pengumuman.dibuat_oleh', '=', 'pengguna.id')
            ->leftJoin('pegawai', 'pengguna.pegawai_id', '=', 'pegawai.id')
            ->select('pengumuman.*', 'pegawai.nama as nama_pegawai_pembuat', 'pengguna.username as username_pembuat')
            ->where(function($q) {
                $q->where('pengumuman.judul', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterKategori, fn ($q) => $q->where('pengumuman.kategori', $this->filterKategori))
            ->orderByDesc('pengumuman.created_at')
            ->paginate($this->perPage);

        return view('livewire.administrator.pengumuman.index', [
            'items' => $items,
        ])->layout('layouts.app');
    }

    public function create()
    {
        $this->pengumuman_id = null;
        $this->kategori = 'pengumuman';
        $this->judul = '';
        $this->konten = '';
        $this->gambar = null;
        $this->gambarLama = null;
        $this->berkas = null;
        $this->berkasLama = null;
        $this->dipublikasikan = false;
        $this->resetValidation();
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $item = DB::table('pengumuman')->find($id);
        if ($item) {
            $this->pengumuman_id  = $item->id;
            $this->kategori        = $item->kategori;
            $this->judul          = $item->judul;
            $this->konten         = $item->konten;
            $this->gambar         = null;
            $this->gambarLama     = $item->gambar;
            $this->berkas         = null;
            $this->berkasLama     = $item->berkas;
            $this->dipublikasikan = (bool) $item->dipublikasikan;
            $this->isModalOpen    = true;
        }
    }

    public function hapusGambarLama()
    {
        $this->gambarLama = null;
    }

    public function hapusBerkasLama()
    {
        $this->berkasLama = null;
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->pengumuman_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->isModalOpen = false;
            return;
        }

        $this->validate();

        $data = [
            'kategori'            => $this->kategori,
            'judul'               => $this->judul,
            'slug'                => Str::slug($this->judul) . '-' . Str::random(5),
            'konten'              => $this->konten,
            'dipublikasikan'      => $this->dipublikasikan,
            'dipublikasikan_pada' => $this->dipublikasikan ? now() : null,
            'dibuat_oleh'         => auth()->id(),
            'updated_at'          => now(),
        ];

        $itemLama = $this->pengumuman_id ? DB::table('pengumuman')->find($this->pengumuman_id) : null;

        if ($this->gambar) {
            if ($itemLama && $itemLama->gambar) {
                Storage::disk('public')->delete($itemLama->gambar);
            }
            $data['gambar'] = $this->gambar->store('pengumuman/gambar', 'public');
        } elseif ($itemLama && ! $this->gambarLama && $itemLama->gambar) {
            // Admin klik "Hapus" pada gambar existing tanpa upload gambar baru
            Storage::disk('public')->delete($itemLama->gambar);
            $data['gambar'] = null;
        }

        if ($this->berkas) {
            if ($itemLama && $itemLama->berkas) {
                Storage::disk('public')->delete($itemLama->berkas);
            }
            $data['berkas'] = $this->berkas->store('pengumuman/berkas', 'public');
            $data['ukuran_berkas'] = $this->berkas->getSize();
            $data['hash_berkas'] = hash_file('sha256', $this->berkas->getRealPath());
        } elseif ($itemLama && ! $this->berkasLama && $itemLama->berkas) {
            Storage::disk('public')->delete($itemLama->berkas);
            $data['berkas'] = null;
            $data['ukuran_berkas'] = null;
            $data['hash_berkas'] = null;
        }

        $label = $this->kategori === 'regulasi' ? 'regulasi' : 'pengumuman';

        if ($this->pengumuman_id) {
            unset($data['slug']); // keep existing slug
            DB::table('pengumuman')->where('id', $this->pengumuman_id)->update($data);
            UserActivityLogger::log('ubah', 'administrator', 'pengumuman', "Mengubah {$label}: {$this->judul}", 'Pengumuman', $this->pengumuman_id, $this->judul);
            session()->flash('success', ucfirst($label) . ' berhasil diperbarui.');
        } else {
            $data['created_at'] = now();
            $id = DB::table('pengumuman')->insertGetId($data);
            UserActivityLogger::log('tambah', 'administrator', 'pengumuman', "Menambah {$label} baru: {$this->judul}", 'Pengumuman', $id, $this->judul);
            session()->flash('success', ucfirst($label) . ' berhasil ditambahkan.');
        }

        $this->isModalOpen = false;
    }

    public function togglePublish($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $item = DB::table('pengumuman')->find($id);
        if ($item) {
            $newStatus = !$item->dipublikasikan;
            DB::table('pengumuman')->where('id', $id)->update([
                'dipublikasikan'      => $newStatus,
                'dipublikasikan_pada' => $newStatus ? now() : null,
                'updated_at'          => now(),
            ]);
            UserActivityLogger::log('ubah', 'administrator', 'pengumuman', ($newStatus ? 'Mempublikasikan' : 'Menyembunyikan')." {$item->kategori}: {$item->judul}", 'Pengumuman', $id, $item->judul);
            session()->flash('success', $newStatus ? 'Berhasil dipublikasikan.' : 'Berhasil disembunyikan.');
        }
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = DB::table('pengumuman')->find($id);
        if ($item && $item->gambar) {
            Storage::disk('public')->delete($item->gambar);
        }
        if ($item && $item->berkas) {
            Storage::disk('public')->delete($item->berkas);
        }
        DB::table('pengumuman')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'administrator', 'pengumuman', "Menghapus " . ($item->kategori ?? 'pengumuman') . ": " . ($item->judul ?? $id), 'Pengumuman', $id, $item->judul ?? null);
        session()->flash('success', 'Berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetValidation();
    }
}
