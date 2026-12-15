@props([
    'name',
    'active' => false,
])

@php
    $fillOpacity = $active ? '0.95' : '0.16';
@endphp

@switch($name)
    @case('grid')
        {{-- Dashboard: Bento 4-tile solid/duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="3" y="3" width="8" height="8" rx="2.2" fill="currentColor" fill-opacity="{{ $active ? '1' : '0.2' }}" stroke="currentColor" stroke-width="1.7"/>
            <rect x="13" y="3" width="8" height="8" rx="2.2" fill="currentColor" fill-opacity="{{ $active ? '0.65' : '0.12' }}" stroke="currentColor" stroke-width="1.7"/>
            <rect x="3" y="13" width="8" height="8" rx="2.2" fill="currentColor" fill-opacity="{{ $active ? '0.65' : '0.12' }}" stroke="currentColor" stroke-width="1.7"/>
            <rect x="13" y="13" width="8" height="8" rx="2.2" fill="currentColor" fill-opacity="{{ $active ? '1' : '0.2' }}" stroke="currentColor" stroke-width="1.7"/>
        </svg>
        @break

    @case('receipt')
        {{-- Order: Tas/Nota Belanja duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M5 5.5A2.5 2.5 0 0 1 7.5 3h9A2.5 2.5 0 0 1 19 5.5V20l-2.33-1.4a1 1 0 0 0-1.06.02L13.3 20.1a1 1 0 0 1-1.1 0l-2.3-1.48a1 1 0 0 0-1.07-.02L5 20V5.5Z" fill="currentColor" fill-opacity="{{ $fillOpacity }}" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
            <path d="M8.5 8.5h7M8.5 12h7M8.5 15.5h4.5" stroke="{{ $active ? '#ffffff' : 'currentColor' }}" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        @break

    @case('scan')
        {{-- Upload Nota (OCR): Dokumen dalam frame scan --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="6.5" y="5.5" width="11" height="13" rx="2" fill="currentColor" fill-opacity="{{ $active ? '0.25' : '0.16' }}"/>
            <path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2" stroke="currentColor" stroke-width="1.85" stroke-linecap="round"/>
            <path d="M9 9.5h6M9 12.5h6M9 15.5h3.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
        </svg>
        @break

    @case('box')
        {{-- Stok: Kubus 3D duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="m12 2.8 8 4.4v9.6l-8 4.4-8-4.4V7.2l8-4.4Z" fill="currentColor" fill-opacity="{{ $active ? '0.22' : '0.14' }}" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/>
            <path d="M12 12.2 20 7.5M12 12.2 4 7.5M12 12.2v9" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="m8.2 5.1 7.6 4.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
        @break

    @case('utensils')
        {{-- Menu Landing: Piring dengan sendok & garpu duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="8.4" fill="currentColor" fill-opacity="{{ $active ? '0.2' : '0.12' }}" stroke="currentColor" stroke-width="1.7"/>
            <circle cx="12" cy="12" r="4.6" stroke="currentColor" stroke-width="1.6"/>
            <path d="M5.2 4.5v4.2a1.6 1.6 0 0 0 3.2 0V4.5M6.8 4.5v15" stroke="{{ $active ? '#ffffff' : 'currentColor' }}" stroke-width="1.6" stroke-linecap="round"/>
            <path d="M18.8 4.5c-1.4.8-2.1 2.1-2.1 3.8 0 1.4.8 2.4 2.1 2.8v8.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @break

    @case('chart')
        {{-- Laporan: Grafik batang kapsul duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="4.5" fill="currentColor" fill-opacity="{{ $active ? '0.18' : '0.12' }}" stroke="currentColor" stroke-width="1.7"/>
            <path d="M8 16v-3.5M12 16V8.5M16 16v-5.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
        </svg>
        @break

    @case('spark')
        {{-- Prediksi: Bintang AI / Forecast duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 3.2 14.3 9.7 20.8 12l-6.5 2.3L12 20.8l-2.3-6.5L3.2 12l6.5-2.3L12 3.2Z" fill="currentColor" fill-opacity="{{ $active ? '0.9' : '0.18' }}" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
            <circle cx="18.5" cy="5.5" r="1.2" fill="currentColor"/>
        </svg>
        @break

    @case('shield')
        {{-- Keamanan: Perisai dengan centang duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 3 5 6v5c0 4.6 2.9 8.4 7 10 4.1-1.6 7-5.4 7-10V6l-7-3Z" fill="currentColor" fill-opacity="{{ $active ? '0.22' : '0.12' }}" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
            <path d="m9.2 12.2 1.9 1.9 3.7-3.8" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @break

    @case('settings')
        {{-- Pengaturan: Sliders / Gear duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="8.5" fill="currentColor" fill-opacity="{{ $active ? '0.18' : '0.12' }}" stroke="currentColor" stroke-width="1.7"/>
            <circle cx="12" cy="12" r="2.8" fill="currentColor" fill-opacity="{{ $active ? '0.9' : '0.25' }}" stroke="currentColor" stroke-width="1.6"/>
            <path d="M12 3.5v2M12 18.5v2M3.5 12h2M18.5 12h2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
        </svg>
        @break

    @case('globe')
        {{-- Lihat Landing Page: Storefront / Globe duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14" stroke="currentColor" stroke-width="1.7"/>
            <ellipse cx="12" cy="12" rx="4" ry="9" stroke="currentColor" stroke-width="1.6"/>
            <path d="M3.5 9.5h17M3.5 14.5h17" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
        @break

    @case('logout')
        {{-- Logout: Door exit duotone --}}
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M10 4H6.5A2.5 2.5 0 0 0 4 6.5v11A2.5 2.5 0 0 0 6.5 20H10" fill="currentColor" fill-opacity="0.14"/>
            <path d="M10 4H6.5A2.5 2.5 0 0 0 4 6.5v11A2.5 2.5 0 0 0 6.5 20H10" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
            <path d="M15.5 8.5 19.5 12l-4 3.5M19 12H9.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @break
@endswitch
