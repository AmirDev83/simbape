@extends('layouts.guest')
@section('title', 'Login')

@section('content')
<div class="min-h-screen flex items-center justify-center relative overflow-hidden bg-bg-primary">
    
    {{-- Background Abstract Elements (Simulating Mockup) --}}
    <div class="absolute inset-0 z-0 opacity-20 pointer-events-none">
        {{-- Grid pattern --}}
        <svg class="absolute inset-0 w-full h-full" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="grid-pattern" width="60" height="60" patternUnits="userSpaceOnUse">
                    <path d="M 60 0 L 0 0 0 60" fill="none" stroke="currentColor" stroke-width="0.5" class="text-slate-500"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid-pattern)"/>
        </svg>
    </div>

    {{-- Bottom Waves (Simulating the mockup) --}}
    <div class="absolute bottom-0 left-0 right-0 h-[40vh] z-0 pointer-events-none overflow-hidden">
        <div class="absolute bottom-0 left-[-10%] right-[-10%] h-full bg-gradient-to-t from-primary/20 to-transparent rounded-[100%] blur-3xl translate-y-1/2"></div>
        <div class="absolute bottom-[-10%] left-[20%] right-[-20%] h-full bg-gradient-to-t from-violet-600/20 to-transparent rounded-[100%] blur-3xl translate-y-1/3"></div>
    </div>

    <div class="container mx-auto px-4 z-10 flex flex-col lg:flex-row items-center justify-between max-w-6xl gap-12 lg:gap-8 relative">
        
        {{-- Left Side: Branding --}}
        <div class="w-full lg:w-1/2 flex flex-col items-center lg:items-start text-center lg:text-left pt-10 lg:pt-0">
            <div class="mb-10 relative group cursor-default">
                <img src="{{ asset('images/simbape_wordmark_transparan.png') }}" alt="SIMBAPE Logo" class="w-full max-w-[400px]">
            </div>
            
            <p class="text-slate-500 text-lg lg:text-xl font-light mb-12">
                Pemerintah Kabupaten Padang Lawas Utara
            </p>

            {{-- Floating Stats Cards (Mockup) --}}
            <div class="flex flex-wrap justify-center lg:justify-start gap-4">
                <div class="glass px-6 py-4 rounded-xl shadow-xl hover:-translate-y-1 transition-transform duration-300">
                    <div class="text-3xl font-bold text-slate-800">89</div>
                    <div class="text-sm text-slate-600 font-medium">OPD Terdaftar</div>
                </div>
                <div class="glass px-6 py-4 rounded-xl shadow-xl hover:-translate-y-1 transition-transform duration-300">
                    <div class="text-3xl font-bold text-slate-800">2.450</div>
                    <div class="text-sm text-slate-600 font-medium">Transaksi</div>
                </div>
            </div>
        </div>

        {{-- Right Side: Login Form --}}
        <div class="w-full lg:w-[480px] mt-8 lg:mt-0">
            <div class="card-simbape shadow-2xl relative overflow-hidden backdrop-blur-md bg-bg-secondary/95 border-bg-elevated">
                
                <div class="text-center mb-8">
                    <h2 class="text-2xl font-bold text-slate-800 mb-2">Masuk ke Sistem</h2>
                    <p class="text-slate-500 text-sm">Gunakan NIP dan password Anda</p>
                </div>

                <form action="{{ route('login.post') }}" method="POST" class="space-y-6">
                    @csrf
                    
                    <div>
                        <label for="login" class="form-label">NIP/Username</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                            </div>
                            <input type="text" name="login" id="login" required autofocus
                                class="form-input pl-10 @error('login') border-red-500 focus:ring-red-500 @enderror" 
                                value="{{ old('login') }}">
                        </div>
                        @error('login')
                            <p class="text-red-400 text-xs mt-1.5 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="form-label">Password</label>
                        <div class="relative" x-data="{ show: false }">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            </div>
                            <input :type="show ? 'text' : 'password'" name="password" id="password" required
                                class="form-input pl-10 pr-10">
                            
                            {{-- Toggle Password Button --}}
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-800 transition-colors">
                                <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="year" class="form-label">Tahun Anggaran</label>
                        <select name="year" id="year" class="form-input cursor-pointer appearance-none">
                            @php $currYear = date('Y'); @endphp
                            @for ($y = $currYear - 1; $y <= $currYear + 2; $y++)
                                <option value="{{ $y }}" {{ $y == 2026 ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-slate-500 mt-6 pt-1 mr-2">
                             <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full btn-primary py-3 text-base shadow-[0_0_20px_rgba(59,130,246,0.25)]">
                            MASUK
                        </button>
                    </div>

                    <div class="text-center pt-2">
                        <p class="text-xs text-slate-500">Hubungi Administrator jika mengalami kendala</p>
                    </div>
                </form>
            </div>
            
            <div class="text-center mt-10">
                <p class="text-xs text-slate-500">SIMBAPE v2.0 &copy; {{ date('Y') }} Kab. Padang Lawas Utara</p>
            </div>
        </div>
    </div>
</div>
@endsection
