<!DOCTYPE html>
<html lang="id" data-theme="simbape">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIMBAPE') &mdash; Sistem Informasi Manajemen Barang Persediaan</title>
    <meta name="description" content="SIMBAPE - Pemerintah Kabupaten Padang Lawas Utara">
    <link rel="icon" type="image/png" href="{{ asset('images/logo_simbape.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="text-slate-800 min-h-screen font-sans antialiased overflow-hidden" x-data="{ sidebarOpen: true }">

    <x-page-loader />

    @php
        $activeModule = session('active_module');
        if (!$activeModule) {
            header("Location: " . route('modules.index'));
            exit;
        }

        // Ambil semua menu aktif sesuai modul, urutkan berdasarkan no_urut
        $semuaMenu = \Illuminate\Support\Facades\DB::table('menu')
            ->where('modul_id', $activeModule->id)
            ->where('status_aktif', true)
            ->orderBy('no_urut')
            ->get();

        // Filter menu sesuai grant LEVEL pengguna (bukan per-orang lagi
        // sejak 2026-08-08 -- lihat App\Models\Level), kecuali Super Admin
        if (!auth()->user()->isSuperAdmin()) {
            $userMenuIds = \Illuminate\Support\Facades\DB::table('level_menu')
                ->where('level_id', auth()->user()->level_id)
                ->where('boleh_lihat', true)
                ->pluck('menu_id')
                ->toArray();
            // Grup tampil kalau punya anak yang boleh dilihat; menu lain harus diberi izin.
            $indukTerpakai = $semuaMenu->filter(fn($m) => $m->induk_id && in_array($m->id, $userMenuIds))->pluck('induk_id')->all();
            $semuaMenu = $semuaMenu->filter(fn($m) => in_array($m->id, $userMenuIds) || in_array($m->id, $indukTerpakai))
                // Import RKA khusus Super Admin.
                ->reject(fn($m) => $m->nama_rute === 'persediaan.import-rka.index');
        }

        // Pisahkan menu induk dan sub-menu
        $menuInduk   = $semuaMenu->whereNull('induk_id')->values();
        $subMenuById = $semuaMenu->whereNotNull('induk_id')->groupBy('induk_id');

        // Tentukan warna tema berdasarkan kode modul
        $themeColor = match(strtolower($activeModule->kode)) {
            'administrator' => 'teal',       // Elegant soft teal
            'persediaan'    => 'blue',       // Clean, professional blue
            'anggaran'      => 'emerald',    // Soft emerald
            'pengadaan'     => 'violet',     // Soft violet
            'laporan'       => 'cyan',       // Cool cyan
            default         => 'indigo',
        };
    @endphp

    <div class="flex h-screen w-full">
        
        {{-- Sidebar --}}
        <aside class="flex-shrink-0 w-64 flex flex-col transition-all duration-300 z-20"
               style="
                 background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 45%, #1e3a8a 100%);
                 box-shadow: 4px 0 24px rgba(0,0,0,0.15);
               "
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full absolute md:relative md:-ml-64'">

            {{-- Logo Area --}}
            <div class="h-16 flex items-center justify-center px-5 shrink-0"
                 style="background: linear-gradient(180deg, #ffffff 0%, #eef4ff 55%, #dbeafe 100%);">
                <img src="{{ asset('images/simbape_logo_transparan.png') }}" alt="SIMBAPE" class="h-10 max-w-full object-contain">
            </div>

            {{-- Module Badge --}}
            <div style="padding: 12px 16px 8px;">
                <div style="
                  display: flex; align-items: center; gap: 8px;
                  padding: 8px 12px; border-radius: 10px;
                  background: rgba(255,255,255,0.12);
                  border: 1px solid rgba(255,255,255,0.18);
                ">
                    <div style="width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,0.9);" class="animate-pulse"></div>
                    <span style="font-size:11px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:rgba(255,255,255,0.9);">{{ $activeModule->nama }}</span>
                </div>
            </div>

            {{-- Navigation --}}
            <nav style="flex:1;padding:4px 12px 16px;overflow-y:auto;" class="custom-scrollbar">
                @foreach($menuInduk as $menu)
                    @php
                        $subMenus      = $subMenuById->get($menu->id, collect());
                        $adaSubMenu    = $subMenus->isNotEmpty();
                        $isActive      = false;
                        $isGroupActive = false;
                        
                        if (!$adaSubMenu && $menu->nama_rute) {
                            try {
                                $isActive = request()->routeIs($menu->nama_rute) || request()->routeIs($menu->nama_rute . '.*');
                            } catch (\Exception $e) {}
                        }
                        
                        if ($adaSubMenu) {
                            foreach ($subMenus as $sub) {
                                if ($sub->nama_rute) {
                                    try {
                                        if (request()->routeIs($sub->nama_rute) || request()->routeIs($sub->nama_rute . '.*')) {
                                            $isGroupActive = true;
                                            break;
                                        }
                                    } catch (\Exception $e) {}
                                }
                            }
                        }

                        $menuActiveStyle  = 'background:rgba(255,255,255,0.2);color:white;border-left:3px solid rgba(255,255,255,0.9);padding-left:9px;font-weight:700;';
                        $menuNormalStyle  = 'background:transparent;color:rgba(255,255,255,0.92);';
                        $groupActiveStyle = 'background:rgba(255,255,255,0.18);color:white;font-weight:700;';
                        $groupNormalStyle = 'background:transparent;color:rgba(255,255,255,0.92);';
                    @endphp

                    @if($adaSubMenu)
                        {{-- Menu Grup dengan Sub-Menu (Collapsible) --}}
                        <div x-data="{ open: {{ $isGroupActive ? 'true' : 'false' }} }" style="margin-top:2px;">
                            <button @click="open = !open"
                                    style="
                                      width:100%;display:flex;align-items:center;justify-content:space-between;
                                      gap:8px;padding:10px 12px;border-radius:10px;
                                      font-size:13.5px;font-weight:600;border:none;cursor:pointer;
                                      transition:all 0.15s;white-space:nowrap;
                                      {{ $isGroupActive ? $groupActiveStyle : $groupNormalStyle }}
                                    "
                                    @mouseenter="if(!open && !{{ $isGroupActive ? 'true':'false' }}) $el.style.background='rgba(255,255,255,0.1)'"
                                    @mouseleave="if(!open && !{{ $isGroupActive ? 'true':'false' }}) $el.style.background='transparent'">
                                <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:0;">
                                    <span style="width:18px;height:18px;min-width:18px;opacity:1;">
                                        @include('components.icon', ['name' => $menu->ikon, 'class' => 'w-5 h-5'])
                                    </span>
                                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $menu->nama }}</span>
                                </div>
                                <svg width="14" height="14" style="flex-shrink:0;min-width:14px;transition:transform 0.2s ease;"
                                     :style="open ? {'transform':'rotate(90deg)'} : {'transform':'rotate(0deg)'}"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>

                            {{-- Sub-menu items --}}
                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                 style="margin-top:2px;margin-left:12px;padding-left:12px;border-left:1px solid rgba(255,255,255,0.2);">
                                @foreach($subMenus as $sub)
                                    @php
                                        $subActive = false;
                                        if ($sub->nama_rute) {
                                            try {
                                                $subActive = request()->routeIs($sub->nama_rute) || request()->routeIs($sub->nama_rute . '.*');
                                            } catch (\Exception $e) {}
                                        }
                                    @endphp
                                    <a href="{{ $sub->nama_rute ? route($sub->nama_rute) : '#' }}" 
                                       wire:navigate
                                       style="
                                         display:flex;align-items:center;gap:8px;
                                         padding:8px 10px;border-radius:8px;
                                         font-size:13px;font-weight:600;
                                         text-decoration:none;
                                         transition:all 0.15s;
                                         {{ $subActive ? 'background:rgba(255,255,255,0.18);color:white;' : 'color:rgba(255,255,255,0.92);' }}
                                       "
                                       onmouseover="if('{{ $subActive }}'!=='1') this.style.background='rgba(255,255,255,0.12)';this.style.color='white';"
                                       onmouseout="if('{{ $subActive }}'!=='1') this.style.background='transparent';this.style.color='rgba(255,255,255,0.92)';">
                                        <div style="width:5px;height:5px;border-radius:50%;flex-shrink:0;background:{{ $subActive ? 'rgba(255,255,255,1)' : 'rgba(255,255,255,0.6)' }};"></div>
                                        {{ $sub->nama }}
                                    </a>
                                @endforeach
                            </div>
                        </div>

                    @else
                        {{-- Menu Tunggal --}}
                        <a href="{{ $menu->nama_rute ? route($menu->nama_rute) : '#' }}" 
                           wire:navigate
                           style="
                             display:flex;align-items:center;gap:10px;
                             padding:10px 12px;border-radius:10px;
                             font-size:13.5px;font-weight:600;
                             text-decoration:none;
                             transition:all 0.15s;
                             margin-top:2px;
                             white-space:nowrap;
                             {{ $isActive ? $menuActiveStyle : $menuNormalStyle }}
                           "
                           onmouseover="if('{{ $isActive }}'!=='1') this.style.background='rgba(255,255,255,0.12)';this.style.color='white';"
                           onmouseout="if('{{ $isActive }}'!=='1') this.style.background='transparent';this.style.color='rgba(255,255,255,0.92)';">
                            <span style="width:18px;height:18px;min-width:18px;opacity:1;">
                                @include('components.icon', ['name' => $menu->ikon, 'class' => 'w-5 h-5'])
                            </span>
                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $menu->nama }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        </aside>

        {{-- Main Content --}}
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-bg-primary">
            
            {{-- Top Navbar --}}
            <header class="h-16 glass border-b border-slate-200/60 flex items-center justify-between px-4 sm:px-6 shrink-0 z-10 sticky top-0">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="text-slate-500 hover:text-slate-800 focus:outline-none">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <a href="{{ route('modules.index') }}" class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 hover:text-slate-800 text-sm font-medium transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        Ganti Modul
                    </a>

                    @if(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin())
                        <livewire:shared.opd-aktif.index />
                    @elseif(auth()->user()->pegawai && auth()->user()->pegawai->opd)
                    <div class="hidden md:flex items-center px-3 py-1.5 rounded-full bg-slate-500/10 text-slate-600 text-xs font-medium border border-slate-200">
                        {{ auth()->user()->pegawai->opd->nama }} 
                        @if(auth()->user()->pegawai->unitKerja) &mdash; {{ auth()->user()->pegawai->unitKerja->nama }} @endif
                    </div>
                    @endif
                </div>

                <div class="flex items-center gap-4 sm:gap-6">
                    <button class="text-slate-500 hover:text-slate-800 relative">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <span class="absolute top-0 right-0 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-bg-secondary"></span>
                    </button>

                    <div class="relative" x-data="{ menuOpen: false }">
                        <button @click="menuOpen = !menuOpen" @click.outside="menuOpen = false" class="flex items-center gap-2 focus:outline-none">
                            <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-sm font-bold text-white shadow-lg">
                                {{ substr(auth()->user()->pegawai->nama ?? auth()->user()->username, 0, 1) }}
                            </div>
                            <span class="hidden sm:block text-sm font-medium text-slate-600">{{ explode(' ', auth()->user()->pegawai->nama ?? auth()->user()->username)[0] }}</span>
                        </button>

                        <div x-show="menuOpen" x-transition x-cloak class="absolute right-0 mt-2 w-48 bg-white border border-slate-200 rounded-xl shadow-xl py-1 z-50">
                            <div class="px-4 py-2 border-b border-slate-100 mb-1">
                                <p class="text-sm font-semibold text-slate-800">{{ auth()->user()->pegawai->nama ?? auth()->user()->username }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ auth()->user()->email }}</p>
                            </div>
                            <a href="#" class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 hover:text-slate-800">Profil</a>
                            <a href="#" class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 hover:text-slate-800">Pengaturan</a>
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-slate-100 mt-1">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-500 hover:bg-red-50 hover:text-red-600">Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Main Scrollable Area --}}
            {{-- Padding-atas sengaja lebih kecil drpd sisi lain (2026-08-10,
                 v3.53) -- dulu `p-4 sm:p-6 lg:p-8` semua sisi bikin jarak ke
                 topbar sticky kelihatan renggang dibanding referensi user
                 (app CI lain miliknya, konten nyaris nempel topbar). GLOBAL,
                 semua halaman -- kalau ada halaman yg py banner warna solid
                 tepat di atas (pola dari RKA, FSD §9 v3.51), efeknya makin
                 kerasa "nempel". Lihat FSD §9 v3.53 & §8 #22 (ditutup). --}}
            <main class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-8 pb-4 sm:pb-6 lg:pb-8 pt-2 sm:pt-3 lg:pt-4">
                
                @if(isset($header))
                    <div class="mb-6">
                        {{ $header }}
                    </div>
                @endif

                @yield('content')
                
                {{ isset($slot) ? $slot : '' }}
                
            </main>
        </div>
    </div>

    @livewireScripts
    {{-- Toast dipicu via Livewire::dispatch('notify', ...) -- lihat
         `App\Livewire\Hooks\FlashToastHook` + listener `Livewire.on('notify', ...)`
         di app.js. Blok <script> lama yg listen DOMContentLoaded DIHAPUS
         2026-08-09 -- itu cuma jalan pas full page load, gak pernah lagi
         setelahnya, jadi toast gak pernah muncul utk aksi AJAX (bug lama). --}}

    @stack('scripts')
</body>
</html>
