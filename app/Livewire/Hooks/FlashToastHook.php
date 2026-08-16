<?php

namespace App\Livewire\Hooks;

use Livewire\ComponentHook;

/**
 * ⚠️ Fix bug lama (2026-08-09, ditemukan user): notif "berhasil disimpan"
 * TIDAK PERNAH muncul untuk aksi apa pun yg gak diikuti reload halaman
 * (klik Simpan di modal manapun -- itu request AJAX Livewire, bukan
 * navigasi ulang). Sebelumnya toast dipicu via `<script>` di
 * `layouts/app.blade.php` yg listen `DOMContentLoaded` -- itu CUMA jalan
 * SEKALI pas page pertama dimuat, gak pernah lagi setelahnya. Curl gak
 * bisa nangkep bug ini krn gak jalanin JS, makanya baru ketahuan sekarang
 * pas dites langsung di browser.
 *
 * Fix: `session('success')`/`'error'`/`'warning'` dikonversi jadi event
 * Livewire (`dispatch('notify', ...)`) di SETIAP response, bukan cuma pas
 * full page load -- ini jalan bener di AJAX maupun page load biasa. Hook
 * ini didaftarkan GLOBAL via `Livewire::componentHook()` di
 * `AppServiceProvider` supaya OTOMATIS berlaku ke SEMUA komponen yg sudah
 * ada TANPA perlu sentuh 20+ file satu2 -- gak ada perubahan di komponen
 * manapun, `session()->flash(...)` yg sudah ditulis di mana2 TETAP JALAN
 * apa adanya.
 *
 * Listener JS-nya ada di `resources/js/app.js` (`Livewire.on('notify', ...)`),
 * gantikan blok `<script>` lama di `layouts/app.blade.php` yg sudah dihapus.
 */
class FlashToastHook extends ComponentHook
{
    public function render($view, $data)
    {
        return function ($html) {
            foreach (['success', 'error', 'warning'] as $type) {
                if (session()->has($type)) {
                    $this->component->dispatch('notify', type: $type, message: session($type));
                }
            }
        };
    }
}
