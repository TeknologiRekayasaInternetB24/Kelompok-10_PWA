@props([
    'title' => 'Dashboard',
    'subtitle' => '',
])

@php
    $user = auth()->user();
    $userName = $user?->name ?? 'Pak Budi';
    $userEmail = $user?->email ?? config('catat_bebek.admin.email', 'admin@example.com');
    $initials = collect(explode(' ', $userName))->filter()->take(2)->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');

    $menuItems = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard'), 'badge' => null, 'icon' => 'grid'],
        ['label' => 'Order', 'route' => 'orders.index', 'active' => request()->routeIs('orders.*'), 'badge' => null, 'icon' => 'receipt'],
        ['label' => 'Upload Nota', 'route' => 'nota.index', 'active' => request()->routeIs('nota.*'), 'badge' => 'OCR', 'icon' => 'scan'],
        ['label' => 'Stok', 'route' => 'stok.index', 'active' => request()->routeIs('stok.*'), 'badge' => null, 'icon' => 'box'],
        ['label' => 'Menu Landing', 'route' => 'menus.index', 'active' => request()->routeIs('menus.*'), 'badge' => null, 'icon' => 'utensils'],
        ['label' => 'Laporan', 'route' => 'laporan.index', 'active' => request()->routeIs('laporan.*'), 'badge' => null, 'icon' => 'chart'],
        ['label' => 'Prediksi', 'route' => 'prediksi.index', 'active' => request()->routeIs('prediksi.*'), 'badge' => null, 'icon' => 'spark'],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F5F4] text-stone-900"
      x-data="{
          sidebarOpen: false,
          notifOpen: false,
          toastMessage: '',
          toastVisible: false,
          toastTimer: null,
          showToast(msg) {
              this.toastMessage = msg;
              this.toastVisible = true;
              clearTimeout(this.toastTimer);
              this.toastTimer = setTimeout(() => { this.toastVisible = false; }, 3200);
          }
      }"
      @toast.window="showToast($event.detail.message)"
>
    <div class="min-h-screen flex">
        {{-- Backdrop Mobile Sidebar --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            x-cloak
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-stone-900/40 backdrop-blur-[1px] min-[960px]:hidden"
        ></div>

        {{-- Sidebar Kiri (gaya Donezo) --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full min-[960px]:translate-x-0'"
            class="fixed min-[960px]:sticky top-0 left-0 z-40 h-screen w-64 shrink-0 bg-[#F8F9F8] border-r border-stone-200/80 flex flex-col justify-between px-4 py-5 transition-transform duration-200 ease-out overflow-y-auto"
        >
            <div>
                {{-- Brand --}}
                <div class="flex items-center justify-between px-2 mb-7">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-emerald-hero text-white flex items-center justify-center shadow-md shadow-emerald-900/15">
                            <svg class="w-6 h-6" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                                <path d="M9 30c0-8.3 6.7-15 15-15h4.2c1.1-4.6 5-8 9.8-8 .9 3.3-.2 6.3-2.5 8.4 3.7 2.1 6 6.1 6 10.6 0 8.3-6.7 15-15 15h-3.5C15.7 41 9 34.3 9 26z" fill="currentColor"/>
                                <circle cx="33.5" cy="16" r="1.8" fill="#145335"/>
                                <path d="M40.5 17.5c3.5-.8 5.8.4 6.8 2.7-2.4 1.5-5.3 1.1-7.3-.7z" fill="#F2C14E"/>
                            </svg>
                        </span>
                        <div>
                            <span class="block text-[17px] font-extrabold tracking-tight text-stone-900 leading-none">{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}</span>
                            <span class="block text-[11px] font-medium text-stone-500 mt-1">Panel Dapur</span>
                        </div>
                    </a>
                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="min-[960px]:hidden p-1.5 rounded-xl text-stone-400 hover:bg-stone-200/60"
                        aria-label="Tutup menu"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Menu Utama --}}
                <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.16em] text-stone-400">Menu</p>
                <nav class="space-y-1" aria-label="Navigasi dashboard">
                    @foreach ($menuItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'group relative flex items-center justify-between px-3 py-2.5 rounded-2xl text-sm transition',
                                'bg-white text-stone-900 font-bold shadow-[0_2px_10px_-4px_rgba(15,23,42,0.12)]' => $item['active'],
                                'text-stone-500 font-medium hover:text-stone-900 hover:bg-white/70' => ! $item['active'],
                            ])
                        >
                            @if ($item['active'])
                                <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#156d42]"></span>
                            @endif

                            <span class="flex items-center gap-3">
                                <span @class([
                                    'w-5 h-5 flex items-center justify-center transition-colors',
                                    'text-[#145335]' => $item['active'],
                                    'text-stone-400 group-hover:text-stone-700' => ! $item['active'],
                                ])>
                                    <x-sidebar-icon :name="$item['icon']" :active="$item['active']" />
                                </span>
                                <span>{{ $item['label'] }}</span>
                            </span>

                            @if ($item['badge'])
                                <span @class([
                                    'px-2 py-0.5 rounded-full text-[10px] font-bold',
                                    'bg-[#156d42] text-white' => $item['active'],
                                    'bg-emerald-950/90 text-white' => ! $item['active'] && $item['badge'] !== 'OCR',
                                    'bg-amber-100 text-amber-800' => $item['badge'] === 'OCR',
                                ])>{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                {{-- Lainnya --}}
                <p class="px-3 mt-7 mb-2 text-[10px] font-bold uppercase tracking-[0.16em] text-stone-400">Lainnya</p>
                <div class="space-y-1">
                    <a
                        href="{{ route('keamanan.index') }}"
                        @class([
                            'group relative flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm transition',
                            'bg-white text-stone-900 font-bold shadow-[0_2px_10px_-4px_rgba(15,23,42,0.12)]' => request()->routeIs('keamanan.*'),
                            'text-stone-500 font-medium hover:text-stone-900 hover:bg-white/70' => ! request()->routeIs('keamanan.*'),
                        ])
                    >
                        @if (request()->routeIs('keamanan.*'))
                            <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#156d42]"></span>
                        @endif
                        <span class="{{ request()->routeIs('keamanan.*') ? 'text-[#145335]' : 'text-stone-400 group-hover:text-stone-700' }} transition-colors">
                            <x-sidebar-icon name="shield" :active="request()->routeIs('keamanan.*')" />
                        </span>
                        <span>Keamanan</span>
                    </a>

                    <a
                        href="{{ route('pengaturan.index') }}"
                        @class([
                            'group relative flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm transition',
                            'bg-white text-stone-900 font-bold shadow-[0_2px_10px_-4px_rgba(15,23,42,0.12)]' => request()->routeIs('pengaturan.*'),
                            'text-stone-500 font-medium hover:text-stone-900 hover:bg-white/70' => ! request()->routeIs('pengaturan.*'),
                        ])
                    >
                        @if (request()->routeIs('pengaturan.*'))
                            <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#156d42]"></span>
                        @endif
                        <span class="{{ request()->routeIs('pengaturan.*') ? 'text-[#145335]' : 'text-stone-400 group-hover:text-stone-700' }} transition-colors">
                            <x-sidebar-icon name="settings" :active="request()->routeIs('pengaturan.*')" />
                        </span>
                        <span>Pengaturan</span>
                    </a>

                    <a
                        href="{{ route('landing') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm font-medium text-stone-500 hover:text-stone-900 hover:bg-white/70 transition"
                    >
                        <span class="text-stone-400 group-hover:text-stone-700 transition-colors">
                            <x-sidebar-icon name="globe" />
                        </span>
                        <span>Lihat Landing Page</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="group w-full flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm font-medium text-stone-500 hover:text-red-700 hover:bg-red-50/80 transition cursor-pointer"
                        >
                            <span class="text-stone-400 group-hover:text-red-600 transition-colors">
                                <x-sidebar-icon name="logout" />
                            </span>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Kartu Bawah Sidebar (terinspirasi kartu gelap referensi) --}}
            <div class="mt-6 rounded-2xl bg-emerald-card-dark p-4 text-white">
                <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Siap Masak Besok
                </span>
                <p class="mt-1.5 text-sm font-bold leading-snug">Mode Seimbang · 44 ekor</p>
                <p class="mt-1 text-[11px] text-emerald-100/75">Sabtu, hujan 80%, 5 pre-order</p>
                <a
                    href="{{ route('prediksi.index') }}"
                    class="mt-3 inline-flex w-full items-center justify-center rounded-full bg-[#1d804f] hover:bg-[#23975e] px-3 py-2 text-xs font-semibold text-white transition"
                >
                    Atur Prediksi
                </a>
            </div>
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex-1 min-w-0 flex flex-col">
            {{-- Topbar --}}
            <header class="sticky top-0 z-20 bg-[#F4F5F4]/90 backdrop-blur-md border-b border-stone-200/70 px-4 sm:px-7 py-3.5">
                <div class="max-w-[1400px] mx-auto flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="min-[960px]:hidden w-10 h-10 rounded-full bg-white border border-stone-200 flex items-center justify-center text-stone-700"
                            aria-label="Buka navigasi"
                        >
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                        </button>

                        <form action="{{ route('orders.index') }}" method="GET" class="relative hidden sm:block w-full max-w-sm">
                            <svg class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <input
                                type="search"
                                name="q"
                                value="{{ request('q') }}"
                                placeholder="Cari order, menu, pelanggan..."
                                class="w-full rounded-full bg-white border border-stone-200/90 pl-10 pr-14 py-2 text-sm text-stone-800 placeholder:text-stone-400 focus:border-[#156d42] focus:outline-none"
                            >
                            <kbd class="absolute right-2.5 top-1/2 -translate-y-1/2 px-2 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-[10px] font-semibold text-stone-500">⌘ F</kbd>
                        </form>
                    </div>

                    <div class="flex items-center gap-2.5 sm:gap-3">
                        <a
                            href="{{ route('nota.index') }}"
                            title="Upload Nota OCR"
                            class="w-10 h-10 rounded-full bg-white border border-stone-200/90 flex items-center justify-center text-stone-600 hover:text-[#156d42] hover:border-emerald-300 transition"
                        >
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V5a1 1 0 0 1 1-1h2M17 4h2a1 1 0 0 1 1 1v2M20 17v2a1 1 0 0 1-1 1h-2M7 20H5a1 1 0 0 1-1-1v-2"/><path d="M8 12h8"/></svg>
                        </a>

                        {{-- Notifikasi --}}
                        <div class="relative">
                            <button
                                type="button"
                                @click="notifOpen = !notifOpen"
                                class="relative w-10 h-10 rounded-full bg-white border border-stone-200/90 flex items-center justify-center text-stone-600 hover:text-[#156d42] transition cursor-pointer"
                                aria-label="Notifikasi"
                            >
                                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                                <span class="absolute top-2 right-2.5 w-2 h-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                            </button>

                            <div
                                x-show="notifOpen"
                                x-cloak
                                @click.outside="notifOpen = false"
                                x-transition
                                class="absolute right-0 mt-2 w-72 rounded-2xl bg-white border border-stone-200 shadow-xl p-3 space-y-2 z-50"
                            >
                                <p class="px-2 text-xs font-bold uppercase tracking-wider text-stone-400">Info Dapur</p>
                                <a href="{{ route('stok.index') }}" class="block rounded-xl bg-red-50/80 border border-red-100 p-2.5 hover:bg-red-50">
                                    <p class="text-xs font-bold text-red-700">Stok Bebek Menipis (17.5%)</p>
                                    <p class="text-[11px] text-red-600/90 mt-0.5">Sisa 7 ekor dari stok awal 40 ekor hari ini.</p>
                                </a>
                                <a href="{{ route('orders.index') }}" class="block rounded-xl bg-emerald-50/70 border border-emerald-100 p-2.5 hover:bg-emerald-50">
                                    <p class="text-xs font-bold text-emerald-900">5 Ekor Pre-order Besok</p>
                                    <p class="text-[11px] text-emerald-700 mt-0.5">Sudah masuk hitungan rekomendasi masak.</p>
                                </a>
                            </div>
                        </div>

                        {{-- Profil User --}}
                        <div class="flex items-center gap-2.5 pl-1 pr-2 py-1 rounded-full bg-white border border-stone-200/90">
                            <span class="w-8 h-8 rounded-full bg-emerald-hero text-white text-xs font-bold flex items-center justify-center">
                                {{ $initials ?: 'BL' }}
                            </span>
                            <div class="hidden md:block text-left leading-tight pr-1">
                                <p class="text-xs font-bold text-stone-900">{{ $userName }}</p>
                                <p class="text-[11px] text-stone-500">{{ $userEmail }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Konten Halaman --}}
            <main class="flex-1 px-4 sm:px-7 py-6">
                <div class="max-w-[1400px] mx-auto space-y-6">
                    @if (session('sukses'))
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800" role="status">
                            {{ session('sukses') }}
                        </div>
                    @endif

                    @if (session('gagal'))
                        <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-3 text-sm font-semibold text-red-700" role="alert">
                            {{ session('gagal') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-900" role="alert">
                            <p class="font-bold">Periksa kembali data berikut:</p>
                            <ul class="mt-1 list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    {{-- Modal Tambah Order Global --}}
    <x-quick-order-modal />

    {{-- Toast Notification --}}
    <div
        x-show="toastVisible"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0 translate-y-2"
        x-cloak
        class="fixed bottom-5 right-5 z-50 rounded-full bg-stone-900 text-white px-5 py-3 text-sm font-medium shadow-xl flex items-center gap-2.5"
        role="status"
    >
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span x-text="toastMessage"></span>
    </div>
</body>
</html>
