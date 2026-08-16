<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // ⚠️ WAJIB di register(), BUKAN boot() -- `ComponentHookRegistry::register()`
        // cuma nambah ke array statis, tapi `ComponentHookRegistry::boot()`
        // (yg beneran masang listener 'render'/dst dari isi array itu) jalan
        // di LivewireServiceProvider::boot(), dan provider PACKAGE (Livewire)
        // di-boot SEBELUM provider APLIKASI ini dlm urutan Laravel -- kalau
        // didaftarkan di boot() sendiri, udah KETINGGALAN KERETA, hook gak
        // pernah nyala (ditemukan 2026-08-09 lewat log debug: closure hook
        // gak pernah kepanggil sama sekali walau kelihatan "terdaftar").
        // Fase register() SEMUA provider (app maupun package) jalan duluan
        // sebelum fase boot() SIAPA PUN, jadi taruh di sini aman.
        \Livewire\Livewire::componentHook(\App\Livewire\Hooks\FlashToastHook::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
