<?php

namespace App\Livewire\Administrator\IntegrasiApisimak;

use App\Models\SinkronisasiKonfig;
use App\Services\ApisimakSyncService;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Livewire\Component;

class Index extends Component
{
    use ChecksMenuAction;

    public ?int $editingId = null;

    public string $endpointUrl = '';

    public string $kredensial = '';

    public string $intervalSinkron = 'manual';

    public ?int $tanggalJadwal = null;

    public string $jamJadwal = '01:00';

    public bool $isActive = false;

    public bool $isModalOpen = false;

    public ?string $testResult = null;

    public ?string $syncResult = null;

    public function render()
    {
        $konfigList = SinkronisasiKonfig::orderBy('entitas')->get();

        return view('livewire.administrator.integrasi-apisimak.index', [
            'konfigList' => $konfigList,
        ])->layout('layouts.app');
    }

    public function generateToken(): void
    {
        $this->kredensial = \Illuminate\Support\Str::random(64);
    }

    public function bukaEdit(int $id): void
    {
        $konfig = SinkronisasiKonfig::findOrFail($id);
        $this->editingId = $konfig->id;
        $this->endpointUrl = $konfig->endpoint_url ?? '';
        $this->kredensial = $konfig->kredensial ?? '';
        $this->intervalSinkron = $konfig->interval_sinkron;
        $this->tanggalJadwal = $konfig->tanggal_jadwal;
        $this->jamJadwal = $konfig->jam_jadwal ? substr($konfig->jam_jadwal, 0, 5) : '01:00';
        $this->isActive = (bool) $konfig->is_active;
        $this->testResult = null;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->editingId = null;
    }

    public function simpan(): void
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            $this->closeModal();
            return;
        }

        $validated = $this->validate([
            'endpointUrl' => ['required', 'url', 'max:255'],
            'kredensial' => ['required', 'string'],
            'intervalSinkron' => ['required', 'in:harian,mingguan,bulanan,manual'],
            'tanggalJadwal' => ['nullable', 'integer', 'min:1', 'max:28'],
            'jamJadwal' => ['required'],
            'isActive' => ['boolean'],
        ]);

        $konfig = SinkronisasiKonfig::findOrFail($this->editingId);
        $konfig->update([
            'endpoint_url' => $validated['endpointUrl'],
            'kredensial' => $validated['kredensial'],
            'interval_sinkron' => $validated['intervalSinkron'],
            'tanggal_jadwal' => $validated['intervalSinkron'] === 'bulanan' ? $validated['tanggalJadwal'] : null,
            'jam_jadwal' => $validated['jamJadwal'],
            'is_active' => $validated['isActive'],
            'dibuat_oleh' => $konfig->dibuat_oleh ?? auth()->id(),
        ]);

        UserActivityLogger::log(
            'ubah',
            'administrator',
            'integrasi-apisimak',
            "Mengubah konfigurasi sinkronisasi: {$konfig->nama}",
            'SinkronisasiKonfig',
            (string) $konfig->id,
            $konfig->nama,
        );

        session()->flash('success', 'Konfigurasi berhasil disimpan.');
        $this->closeModal();
    }

    public function tesKoneksi(int $id, ApisimakSyncService $service): void
    {
        $konfig = SinkronisasiKonfig::findOrFail($id);
        $ok = $service->testConnection($konfig->entitas);
        $this->testResult = ($ok ? 'Berhasil terhubung: ' : 'Gagal terhubung: ') . $konfig->nama;
    }

    public function sinkronSekarang(int $id, ApisimakSyncService $service): void
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $konfig = SinkronisasiKonfig::findOrFail($id);

        if ($konfig->entitas !== 'opd_upt') {
            $this->syncResult = "{$konfig->nama}: entitas ini tidak pakai sinkron massal, cukup dicari per-NIP.";
            return;
        }

        try {
            $log = $service->syncOpdUpt();
            $this->syncResult = "{$konfig->nama}: {$log->status} — diproses {$log->jumlah_diproses}, baru {$log->jumlah_baru}, diperbarui {$log->jumlah_diperbarui}, gagal {$log->jumlah_gagal}.";
        } catch (\Throwable $e) {
            $this->syncResult = "{$konfig->nama}: GAGAL — {$e->getMessage()}";
        }

        UserActivityLogger::log(
            'sinkronisasi',
            'administrator',
            'integrasi-apisimak',
            "Sinkron manual: {$konfig->nama} — {$this->syncResult}",
            'SinkronisasiKonfig',
            (string) $konfig->id,
            $konfig->nama,
        );
    }
}
