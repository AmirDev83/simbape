<div class="min-h-screen flex items-center justify-center relative overflow-hidden bg-bg-primary">
    <div class="absolute inset-0 z-0 opacity-20 pointer-events-none">
        <svg class="absolute inset-0 w-full h-full" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="grid-pattern" width="60" height="60" patternUnits="userSpaceOnUse">
                    <path d="M 60 0 L 0 0 0 60" fill="none" stroke="currentColor" stroke-width="0.5" class="text-slate-500"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid-pattern)"/>
        </svg>
    </div>

    <div class="w-full max-w-md mx-4 z-10">
        <div class="card-simbape shadow-2xl backdrop-blur-md bg-bg-secondary/95 border-bg-elevated">
            <div class="text-center mb-8">
                <div class="w-14 h-14 rounded-full bg-amber-500/10 border border-amber-500/20 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <h2 class="text-xl font-bold text-slate-800 mb-2">Ganti Username & Password</h2>
                <p class="text-slate-500 text-sm">Akun Anda masih pakai kredensial bawaan (NIP) — wajib diganti dulu sebelum bisa lanjut.</p>
            </div>

            <form wire:submit="simpan" class="space-y-5">
                <div>
                    <label class="form-label">Username Baru</label>
                    <input type="text" wire:model="username" class="form-input">
                    @error('username') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="form-label">Password Baru</label>
                    <x-password-input wire-model="password_baru" placeholder="Min. 8 karakter" />
                    @error('password_baru') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <x-password-input wire-model="password_baru_confirmation" placeholder="Ulangi password baru" />
                </div>

                <button type="submit" class="w-full btn-primary py-3 flex items-center justify-center gap-2" wire:loading.attr="disabled" wire:target="simpan">
                    <x-spinner target="simpan" />
                    <span wire:loading.remove wire:target="simpan">Simpan & Lanjutkan</span>
                    <span wire:loading wire:target="simpan">Menyimpan...</span>
                </button>
            </form>

            <form action="{{ route('logout') }}" method="POST" class="text-center pt-4 mt-2 border-t border-bg-elevated">
                @csrf
                <button type="submit" class="text-xs text-slate-500 hover:text-slate-800">Keluar</button>
            </form>
        </div>
    </div>
</div>
