@php
    $stokHariIni = $ringkasan['stok'];
    $stokAwal = $stokHariIni?->stok_awal ?? 0;
    $stokTerjual = $stokHariIni?->terjual ?? 0;
    $stokSisa = $stokHariIni?->sisa ?? 0;
    $stokPersen = $stokHariIni?->persentase_sisa ?? 0;
    $stokMenipis = $stokHariIni?->stokMenipis() ?? false;
@endphp

<x-layouts.app title="Dashboard">
    {{-- Header & Tombol Aksi Cepat --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Dashboard</h1>
            <p class="mt-0.5 text-sm text-stone-500">Ringkasan penjualan, status stok dapur, dan rekomendasi masak besok.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                @click="$dispatch('open-modal', 'quick-order')"
                class="inline-flex items-center gap-2 rounded-full bg-emerald-hero px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer"
            >
                <span class="text-base leading-none">+</span>
                <span>Tambah Order</span>
            </button>

            <a
                href="{{ route('nota.index') }}"
                class="inline-flex items-center gap-2 rounded-full border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-stone-800 hover:bg-stone-50 transition"
            >
                <svg class="w-4 h-4 text-[#156d42]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <span>Upload Nota</span>
            </a>
        </div>
    </div>

    {{-- Baris 1 (Grid 3 Kolom): Kartu Lebar Rekomendasi Masak Besok (2 kol) + Panel Cuaca Besok (1 kol) --}}
    <div
        class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5"
        x-data="tomorrowCookCard({
            target: {{ $prediksi->prediksi_final }},
            minRange: {{ $prediksi->rentang_min }},
            maxRange: {{ $prediksi->rentang_max }},
            label: '{{ $prediksi->jumlah_final_dimasak ? 'Diubah manual' : ($prediksi->prediksi_awal ? 'Prediksi awal' : 'Prediksi sistem') }}',
            reason: @js(Str::limit(implode(' ', array_slice($prediksi->alasan ?? [], 0, 2)), 160))
        })"
    >
        {{-- Kartu Lebar: Rekomendasi Masak Besok --}}
        <section class="lg:col-span-2 rounded-3xl bg-emerald-hero text-white p-6 sm:p-7 shadow-[0_20px_45px_-24px_rgba(12,77,45,0.65)] flex flex-col justify-between relative overflow-hidden">
            <div class="flex items-start justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-base sm:text-lg font-bold text-white/95">Rekomendasi masak besok</h2>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-white/15 border border-white/20 px-3 py-0.5 text-xs font-semibold text-emerald-50"
                        x-text="label"
                    ></span>
                </div>

                <a
                    href="{{ route('prediksi.index') }}"
                    class="w-9 h-9 rounded-full bg-white text-stone-900 flex items-center justify-center shrink-0 hover:scale-105 transition"
                    title="Lihat detail prediksi"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </a>
            </div>

            <div class="mt-5 flex flex-col sm:flex-row sm:items-end justify-between gap-5">
                <div>
                    <div class="flex items-baseline gap-3">
                        <span class="text-5xl sm:text-6xl font-extrabold tracking-tight tabular-nums" x-text="target"></span>
                        <span class="text-xl sm:text-2xl font-bold text-emerald-100">ekor</span>
                    </div>
                    <p class="mt-2 inline-flex items-center gap-2 rounded-full bg-black/20 px-3.5 py-1 text-xs font-medium text-emerald-100">
                        <span>Rentang aman:</span>
                        <strong class="text-white" x-text="`${minRange}–${maxRange} ekor`"></strong>
                    </p>
                </div>

                <div class="flex flex-col sm:items-end gap-3">
                    <p class="text-sm text-emerald-50/95 bg-white/10 border border-white/15 rounded-2xl px-4 py-2.5">
                        <span class="block text-[10px] uppercase tracking-wider text-emerald-200 font-semibold">Alasan singkat</span>
                        <span class="font-medium" x-text="reason"></span>
                    </p>

                    <button
                        type="button"
                        @click="openEdit()"
                        class="inline-flex items-center gap-2 rounded-full bg-white text-[#145335] px-5 py-2 text-xs font-bold shadow-sm hover:bg-emerald-50 transition cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        <span>Ubah angka</span>
                    </button>
                </div>
            </div>

            {{-- Modal Ubah Angka --}}
            <x-modal name="edit-prediction" title="Ubah Angka Rekomendasi Besok" maxWidth="max-w-md">
                <form method="POST" action="{{ route('prediksi.angka-final', $prediksi) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <p class="text-sm text-stone-600">Sesuaikan jumlah bebek yang akan dimasak besok jika ada informasi tambahan dari dapur atau pesanan mendadak.</p>
                    <div>
                        <label for="dash-target" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-2">Jumlah Bebek (ekor)</label>
                        <input
                            id="dash-target"
                            type="number"
                            name="jumlah_final_dimasak"
                            min="1"
                            max="1000"
                            value="{{ old('jumlah_final_dimasak', $prediksi->prediksi_final) }}"
                            class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3 text-lg font-bold text-stone-900 focus:border-[#156d42] focus:bg-white focus:outline-none"
                        >
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="$dispatch('close-modal')" class="rounded-full border border-stone-200 px-4 py-2 text-sm font-semibold text-stone-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-full bg-emerald-hero px-5 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </x-modal>
        </section>

        {{-- Panel Cuaca Besok --}}
        <section class="rounded-3xl bg-emerald-card-dark text-white p-6 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-300">Cuaca Besok</span>
                    <h2 class="mt-1 text-lg font-bold">{{ $lokasi['location_name'] ?? config('catat_bebek.usaha.location_name', 'Lokasi warung') }}</h2>
                </div>
                <span class="w-12 h-12 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center text-amber-300">
                    {{-- Ikon Awan Hujan --}}
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/>
                        <path d="M16 14v6M8 14v6M12 16v6" stroke="#7dd3fc"/>
                    </svg>
                </span>
            </div>

            <div class="my-4 flex items-end justify-between">
                <div>
                    <p class="text-4xl font-extrabold tracking-tight tabular-nums">
                        @if ($cuaca?->suhu_max !== null)
                            Maks {{ number_format($cuaca->suhu_max, 1, ',', '.') }}°C
                        @else
                            —°C
                        @endif
                    </p>
                    <p class="mt-1 text-sm text-emerald-100/80">{{ $dampakCuaca['label'] }}</p>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-400/20 border border-sky-300/30 px-3 py-1 text-xs font-bold text-sky-200">
                        💧 Hujan {{ $cuaca?->prob_hujan ?? 0 }}%
                    </span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/10 border border-white/10 px-3.5 py-2.5 text-xs text-emerald-100/90 space-y-2">
                <p>{{ $dampakCuaca['keterangan'] }}</p>
                <p class="text-[11px] text-emerald-100/80">
                    Sumber lokasi: <strong class="text-white">{{ $sumberLokasi }}</strong>.
                    Lokasi hanya diambil saat tombol ditekan, lalu dipakai untuk prakiraan cuaca.
                </p>

                <div x-data="locationPanel()" class="pt-1">
                    <button
                        type="button"
                        @click="update($refs.form)"
                        :disabled="memuat"
                        class="inline-flex items-center gap-1.5 rounded-full bg-white text-[#145335] px-3.5 py-1.5 text-[11px] font-bold shadow-sm hover:bg-emerald-50 transition disabled:opacity-60 cursor-pointer"
                    >
                        <span x-text="memuat ? 'Mengambil lokasi…' : 'Perbarui lokasi'"></span>
                    </button>
                    <p x-show="pesan" x-cloak x-text="pesan" class="mt-2 text-[11px] font-medium" :class="gagal ? 'text-amber-200' : 'text-emerald-200'"></p>

                    <form x-ref="form" method="POST" action="{{ route('lokasi.update') }}" class="hidden">
                        @csrf
                        <input type="hidden" name="latitude" value="">
                        <input type="hidden" name="longitude" value="">
                        <input type="hidden" name="location_name" value="Lokasi GPS">
                    </form>
                </div>
            </div>
        </section>
    </div>

    {{-- Baris 2: Kartu Ringkas (Omzet hari ini, Jumlah order, Produk terlaris, Sisa stok) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Omzet hari ini --}}
        <article class="rounded-3xl bg-white border border-stone-200/80 p-4 min-[1280px]:p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-stone-600">Omzet hari ini</span>
                <a href="{{ route('laporan.index') }}" class="w-8 h-8 rounded-full border border-stone-200 flex items-center justify-center text-stone-600 hover:border-[#156d42] hover:text-[#156d42] transition" title="Lihat laporan">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </a>
            </div>
            <p class="mt-3 text-xl sm:text-2xl min-[1280px]:text-3xl font-extrabold tracking-tight text-stone-900 tabular-nums">Rp{{ number_format($ringkasan['omzet_hari_ini'], 0, ',', '.') }}</p>
            <p class="mt-3 flex flex-wrap items-center gap-1.5 gap-y-1 text-xs font-medium text-emerald-700">
                @if ($ringkasan['perubahan_omzet'] !== null)
                    <span @class([
                        'px-2 py-0.5 rounded-md border font-bold',
                        'bg-emerald-50 border-emerald-200' => $ringkasan['perubahan_omzet'] >= 0,
                        'bg-red-50 border-red-200 text-red-700' => $ringkasan['perubahan_omzet'] < 0,
                    ])>{{ $ringkasan['perubahan_omzet'] >= 0 ? '↑' : '↓' }} {{ number_format(abs($ringkasan['perubahan_omzet']), 1, ',', '.') }}%</span>
                @else
                    <span class="px-2 py-0.5 rounded-md bg-stone-100 border border-stone-200 font-bold text-stone-600">—</span>
                @endif
                <span class="text-stone-500">dari kemarin</span>
            </p>
        </article>

        {{-- Jumlah order --}}
        <article class="rounded-3xl bg-white border border-stone-200/80 p-4 min-[1280px]:p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-stone-600">Jumlah order</span>
                <a href="{{ route('orders.index') }}" class="w-8 h-8 rounded-full border border-stone-200 flex items-center justify-center text-stone-600 hover:border-[#156d42] hover:text-[#156d42] transition" title="Lihat order">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </a>
            </div>
            <p class="mt-3 text-xl sm:text-2xl min-[1280px]:text-3xl font-extrabold tracking-tight text-stone-900 tabular-nums">{{ $ringkasan['jumlah_order'] }} order</p>
            <p class="mt-3 flex flex-wrap items-center gap-1.5 gap-y-1 text-xs text-stone-500">
                <span class="px-2 py-0.5 rounded-md bg-stone-100 border border-stone-200 font-bold text-stone-700">{{ $ringkasan['jumlah_dine_in'] }} dine-in</span>
                <span>{{ $ringkasan['jumlah_bukan_dine_in'] }} bawa pulang/online</span>
            </p>
        </article>

        {{-- Produk terlaris --}}
        <article class="rounded-3xl bg-white border border-stone-200/80 p-4 min-[1280px]:p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-stone-600">Produk terlaris</span>
                <a href="{{ route('laporan.index') }}" class="w-8 h-8 rounded-full border border-stone-200 flex items-center justify-center text-stone-600 hover:border-[#156d42] hover:text-[#156d42] transition" title="Lihat detail produk">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </a>
            </div>
            <p class="mt-3 text-lg sm:text-xl min-[1280px]:text-[22px] font-extrabold tracking-tight text-stone-900 leading-tight">{{ $ringkasan['produk_terlaris'] ?? 'Belum ada penjualan' }}</p>
            <p class="mt-3 flex flex-wrap items-center gap-1.5 gap-y-1 text-xs text-stone-500">
                <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 font-bold text-amber-800">{{ $ringkasan['produk_terlaris_qty'] }} porsi</span>
                <span>{{ number_format($ringkasan['produk_terlaris_persentase'], 1, ',', '.') }}% dari total porsi</span>
            </p>
        </article>

        {{-- Sisa stok --}}
        <article class="rounded-3xl bg-white border border-stone-200/80 p-4 min-[1280px]:p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-stone-600">Sisa stok</span>
                <a href="{{ route('stok.index') }}" class="w-8 h-8 rounded-full border border-stone-200 flex items-center justify-center text-stone-600 hover:border-[#156d42] hover:text-[#156d42] transition" title="Kelola stok">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </a>
            </div>
            <p @class([
                'mt-3 text-xl sm:text-2xl min-[1280px]:text-3xl font-extrabold tracking-tight tabular-nums',
                'text-red-600' => $stokMenipis,
                'text-stone-900' => ! $stokMenipis,
            ])>{{ $stokSisa }} ekor</p>
            <p class="mt-3 flex flex-wrap items-center gap-1.5 gap-y-1 text-xs">
                <span @class([
                    'px-2 py-0.5 rounded-md border font-bold',
                    'bg-red-50 border-red-200 text-red-700' => $stokMenipis,
                    'bg-emerald-50 border-emerald-200 text-emerald-800' => ! $stokMenipis,
                ])>{{ number_format($stokPersen, 1, ',', '.') }}% sisa</span>
                <span class="text-stone-500">{{ $stokMenipis ? 'Perlu siapkan besok' : 'Stok masih aman' }}</span>
            </p>
        </article>
    </div>

    {{-- Baris 3 (Grid 3 Kolom): Grafik Omzet 7 Hari, Panel Status Stok, Pre-order Mendatang --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5">
        {{-- Grafik batang kecil omzet 7 hari terakhir (gaya kapsul Donezo) --}}
        <section
            class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] flex flex-col justify-between"
            x-data="{
                bars: @js($weeklyBars),
                activeIndex: 2
            }"
        >
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-base font-bold text-stone-900">Omzet 7 Hari Terakhir</h2>
                    <p class="text-xs text-stone-500">
                        <span x-text="bars[activeIndex].day"></span> ·
                        <strong class="text-stone-800" x-text="bars[activeIndex].amount"></strong>
                        <span class="text-stone-400"> (target harian)</span>
                    </p>
                </div>
                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-[11px] font-bold text-[#145335]">7 hari</span>
            </div>

            <div class="pt-10 pb-1 px-1">
                <div class="h-44 flex items-end justify-between gap-2.5 sm:gap-3">
                    <template x-for="(bar, idx) in bars" :key="idx">
                        <button
                            type="button"
                            @mouseenter="activeIndex = idx"
                            @click="activeIndex = idx"
                            class="group relative flex-1 h-full flex flex-col items-center justify-end cursor-pointer focus:outline-none"
                            :aria-label="`${bar.day}: ${bar.pct}% (${bar.amount})`"
                        >
                            {{-- Kapsul Bar --}}
                            <div
                                class="relative w-full max-w-[42px] rounded-full transition-all duration-300"
                                :class="{
                                    'bg-diagonal-stripes': bar.style === 'striped',
                                    'bg-[#16794b]': bar.style === 'emerald',
                                    'bg-[#57bf8e]': bar.style === 'mint',
                                    'bg-[#0f472b]': bar.style === 'forest',
                                    'ring-2 ring-emerald-700/20 ring-offset-2': activeIndex === idx
                                }"
                                :style="`height: ${bar.pct}%`"
                            >
                                {{-- Floating Badge + Dot Marker pada Bar Aktif --}}
                                <div
                                    x-show="activeIndex === idx"
                                    x-transition.opacity.duration.150ms
                                    class="absolute -top-8 left-1/2 -translate-x-1/2 flex flex-col items-center pointer-events-none z-10"
                                >
                                    <span
                                        class="whitespace-nowrap rounded-lg bg-[#f3f6f4] border border-stone-200/90 px-2 py-0.5 text-[11px] font-bold text-[#145335] shadow-sm"
                                        x-text="`${bar.pct}%`"
                                    ></span>
                                    <span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-white border-2 border-[#145335] shadow-xs"></span>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>

                {{-- Label Hari --}}
                <div class="mt-3 flex items-center justify-between gap-2.5 sm:gap-3">
                    <template x-for="(bar, idx) in bars" :key="'lbl-' + idx">
                        <span
                            class="flex-1 text-center text-xs font-medium transition-colors"
                            :class="activeIndex === idx ? 'text-stone-900 font-bold' : 'text-stone-400'"
                            x-text="bar.short"
                        ></span>
                    </template>
                </div>
            </div>
        </section>

        {{-- Panel Status Stok (Bar merah jika sisa <= 20%) --}}
        <section
            class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] flex flex-col justify-between"
            x-data="{
                initial: {{ $stokAwal }},
                sold: {{ $stokTerjual }},
                remaining: {{ $stokSisa }},
                pct: {{ $stokPersen }},
                get isLow() { return this.pct <= 20; }
            }"
        >
            <div>
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Status Stok Hari Ini</h2>
                        <p class="text-xs text-stone-500">Update real-time dari catatan kasir</p>
                    </div>
                    <span
                        :class="isLow ? 'bg-red-100 text-red-700 border-red-200' : 'bg-emerald-100 text-[#145335] border-emerald-200'"
                        class="rounded-full border px-2.5 py-1 text-[11px] font-bold"
                        x-text="isLow ? 'Menipis (≤ 20%)' : 'Aman'"
                    ></span>
                </div>

                {{-- Angka Stok Awal, Terjual, Sisa --}}
                <div class="mt-5 grid grid-cols-3 gap-2.5 text-center">
                    <div class="rounded-2xl bg-stone-50 border border-stone-100 p-3">
                        <p class="text-[11px] font-medium text-stone-500">Stok Awal</p>
                        <p class="mt-1 text-xl font-extrabold text-stone-900 tabular-nums" x-text="`${initial}`"></p>
                        <p class="text-[10px] text-stone-400">ekor</p>
                    </div>
                    <div class="rounded-2xl bg-stone-50 border border-stone-100 p-3">
                        <p class="text-[11px] font-medium text-stone-500">Terjual</p>
                        <p class="mt-1 text-xl font-extrabold text-stone-900 tabular-nums" x-text="`${sold}`"></p>
                        <p class="text-[10px] text-stone-400">ekor</p>
                    </div>
                    <div
                        :class="isLow ? 'bg-red-50/90 border-red-200' : 'bg-emerald-50/90 border-emerald-200'"
                        class="rounded-2xl border p-3"
                    >
                        <p class="text-[11px] font-medium" :class="isLow ? 'text-red-700' : 'text-emerald-800'">Sisa</p>
                        <p class="mt-1 text-xl font-extrabold tabular-nums" :class="isLow ? 'text-red-700' : 'text-[#145335]'" x-text="`${remaining}`"></p>
                        <p class="text-[10px]" :class="isLow ? 'text-red-500' : 'text-emerald-600'" x-text="`${pct}% tersisa`"></p>
                    </div>
                </div>

                {{-- Bar Indikator (Merah jika sisa 20% atau kurang) --}}
                <div class="mt-5">
                    <div class="flex items-center justify-between text-xs font-semibold mb-2">
                        <span class="text-stone-600">Indikator Sisa Stok</span>
                        <span :class="isLow ? 'text-red-600' : 'text-[#156d42]'" x-text="`${pct}%`"></span>
                    </div>
                    <div class="h-3.5 w-full rounded-full bg-stone-100 overflow-hidden p-0.5 border border-stone-200/70">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="isLow ? 'bg-red-500' : 'bg-[#156d42]'"
                            :style="`width: ${Math.max(4, pct)}%`"
                        ></div>
                    </div>
                    <p x-show="isLow" class="mt-2 text-xs font-medium text-red-600">
                        Peringatan: Sisa stok sudah ≤ 20%. Pertimbangkan tutup pre-order hari ini atau tambah stok besok.
                    </p>
                </div>
            </div>

            <div class="mt-5 pt-4 border-t border-stone-100 flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-stone-500">
                    @if ($stokHariIni === null)
                        Belum ada catatan stok hari ini
                    @elseif ($stokHariIni->jam_habis)
                        Habis pada {{ $stokHariIni->jam_habis }}
                    @else
                        Terjual {{ $stokTerjual }} dari {{ $stokAwal }} ekor
                    @endif
                </span>
                <a href="{{ route('stok.index') }}" class="text-xs font-bold text-[#156d42] hover:underline">Kelola Stok →</a>
            </div>
        </section>

        {{-- Daftar Pre-order Mendatang --}}
        <section class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Pre-order Mendatang</h2>
                        <p class="text-xs text-stone-500">Total {{ $ringkasan['total_preorder_ekor'] }} ekor terjadwal</p>
                    </div>
                    <button
                        type="button"
                        @click="$dispatch('open-modal', 'quick-order')"
                        class="rounded-full border border-stone-200 px-3 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-50 transition cursor-pointer"
                    >+ Baru</button>
                </div>

                <div class="space-y-3">
                    @forelse ($upcomingPreorders as $po)
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-3 hover:bg-stone-50 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-xl bg-emerald-100 text-[#145335] font-extrabold text-xs flex items-center justify-center shrink-0">
                                    {{ (int) ceil($po->jumlah_ekor) }}e
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-stone-900 truncate">{{ $po->pelanggan ?: 'Pelanggan Umum' }}</p>
                                    <p class="text-xs text-stone-500 truncate">{{ $po->items_ringkas }} · {{ $po->tanggal_pengambilan?->translatedFormat('d M') }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full bg-white border border-stone-200 px-2.5 py-1 text-[11px] font-semibold text-stone-700">
                                Terjadwal
                            </span>
                        </div>
                    @empty
                        <p class="rounded-2xl border border-dashed border-stone-200 bg-stone-50/60 px-4 py-6 text-center text-sm text-stone-500">
                            Belum ada pre-order mendatang.
                        </p>
                    @endforelse
                </div>
            </div>

            <a href="{{ route('orders.index') }}" class="mt-4 inline-flex items-center justify-center rounded-full border border-stone-200 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50 transition">
                Lihat Semua Pre-order →
            </a>
        </section>
    </div>

    {{-- Baris 4: Tabel Order Terbaru (5 baris) --}}
    <section class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-stone-900">Order Terbaru</h2>
                <p class="text-xs text-stone-500">5 transaksi terakhir yang masuk hari ini</p>
            </div>
            <a href="{{ route('orders.index') }}" class="text-xs font-bold text-[#156d42] hover:underline">
                Kelola Semua Order →
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-stone-100 text-[11px] font-bold uppercase tracking-wider text-stone-400">
                        <th class="py-3 pr-4">Kode</th>
                        <th class="py-3 pr-4">Jam</th>
                        <th class="py-3 pr-4">Menu</th>
                        <th class="py-3 pr-4">Pelanggan</th>
                        <th class="py-3 pr-4">Tipe</th>
                        <th class="py-3 pr-4">Bayar</th>
                        <th class="py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-sm">
                    @forelse ($recentOrders as $order)
                        <tr class="hover:bg-stone-50/70 transition">
                            <td class="py-3.5 pr-4 font-bold text-stone-900">{{ $order->kode }}</td>
                            <td class="py-3.5 pr-4 text-stone-500 tabular-nums">{{ $order->created_at?->format('H:i') }}</td>
                            <td class="py-3.5 pr-4 font-medium text-stone-800">{{ $order->items_ringkas }}</td>
                            <td class="py-3.5 pr-4 text-stone-600">{{ $order->pelanggan ?: 'Pelanggan Umum' }}</td>
                            <td class="py-3.5 pr-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                    'bg-emerald-50 text-[#145335]' => $order->tipe === \App\Enums\OrderType::DineIn,
                                    'bg-sky-50 text-sky-700' => $order->tipe === \App\Enums\OrderType::Online,
                                    'bg-amber-50 text-amber-800' => $order->tipe === \App\Enums\OrderType::Bulk,
                                    'bg-stone-100 text-stone-700' => $order->tipe === \App\Enums\OrderType::Takeaway,
                                ])>{{ $order->tipe->label() }}</span>
                            </td>
                            <td class="py-3.5 pr-4 text-stone-600">{{ $order->metode_bayar }}</td>
                            <td class="py-3.5 text-right font-bold text-stone-900 tabular-nums">
                                Rp{{ number_format($order->total, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-sm text-stone-500">
                                Belum ada order. Mulai catat transaksi pertama dari tombol Tambah Order.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
