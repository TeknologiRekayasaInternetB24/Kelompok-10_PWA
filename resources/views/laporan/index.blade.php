<x-layouts.app title="Laporan Penjualan">
    <div x-data="{ tab: '{{ $tab }}' }" class="space-y-6">
        {{-- Header & Tombol Ekspor CSV --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Laporan</h1>
                <p class="mt-0.5 text-sm text-stone-500">Evaluasi omzet harian, perbandingan mingguan, jam ramai, dan efisiensi stok.</p>
            </div>

            <a
                :href="tab === 'harian'
                    ? '{{ route('laporan.ekspor', ['tab' => 'harian', 'tanggal' => $harian['tanggal']]) }}'
                    : '{{ route('laporan.ekspor', ['tab' => 'mingguan', 'mulai' => $mingguan['mulai']]) }}'"
                class="inline-flex items-center gap-2 rounded-full border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-stone-800 hover:bg-stone-50 transition cursor-pointer"
            >
                <svg class="w-4 h-4 text-[#156d42]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Ekspor CSV</span>
            </a>
        </div>

        {{-- Tab Harian & Mingguan --}}
        <div class="inline-flex rounded-full bg-white border border-stone-200 p-1 shadow-xs">
            <button
                type="button"
                @click="tab = 'harian'"
                :class="tab === 'harian' ? 'bg-emerald-hero text-white shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                class="rounded-full px-5 py-2 text-sm font-semibold transition cursor-pointer"
            >Laporan Harian</button>
            <button
                type="button"
                @click="tab = 'mingguan'"
                :class="tab === 'mingguan' ? 'bg-emerald-hero text-white shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                class="rounded-full px-5 py-2 text-sm font-semibold transition cursor-pointer"
            >Laporan Mingguan</button>
        </div>

        {{-- TAB HARIAN --}}
        <div x-show="tab === 'harian'" class="space-y-5">
            {{-- Filter Tanggal --}}
            <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl bg-white border border-stone-200 p-4">
                <input type="hidden" name="tab" value="harian">
                <div>
                    <label for="tanggal-laporan" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Tanggal laporan</label>
                    <input
                        id="tanggal-laporan"
                        type="date"
                        name="tanggal"
                        value="{{ $harian['tanggal'] }}"
                        class="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-sm font-semibold text-stone-900 focus:border-[#156d42] focus:bg-white focus:outline-none"
                    >
                </div>
                <button type="submit" class="rounded-full bg-emerald-hero px-4 py-2 text-sm font-semibold text-white cursor-pointer">Tampilkan</button>
                <span class="text-xs text-stone-500">{{ $harian['label_tanggal'] }}</span>
            </form>

            @if ($harian['jumlah_order'] === 0)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Belum ada order pada tanggal ini. Pilih tanggal lain atau catat order terlebih dahulu.
                </div>
            @endif

            {{-- Ringkasan Harian --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <article class="rounded-3xl bg-emerald-hero text-white p-6 shadow-[0_18px_40px_-24px_rgba(12,77,45,0.6)]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-100">Omzet Tanggal Ini</p>
                    <p class="mt-2 text-3xl font-extrabold tabular-nums">Rp{{ number_format($harian['omzet'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-emerald-100/90">
                        @if ($harian['perubahan_omzet'] !== null)
                            {{ $harian['perubahan_omzet'] >= 0 ? '+' : '' }}{{ number_format($harian['perubahan_omzet'], 1, ',', '.') }}% dibanding kemarin (Rp{{ number_format($harian['omzet_kemarin'], 0, ',', '.') }})
                        @else
                            Belum ada omzet pembanding kemarin.
                        @endif
                    </p>
                </article>

                <article class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Jumlah Order</p>
                    <p class="mt-2 text-3xl font-extrabold text-stone-900 tabular-nums">{{ $harian['jumlah_order'] }} order</p>
                    <p class="mt-2 text-xs text-stone-500">Rata-rata nilai order Rp{{ number_format($harian['rata_order'], 0, ',', '.') }}</p>
                </article>

                <article class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Produk Terlaris</p>
                    <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ $harian['produk_terlaris'] ?? 'Belum ada' }}</p>
                    <p class="mt-2 text-xs text-stone-500">
                        @if ($harian['produk_terlaris'] !== null)
                            {{ $harian['produk_terlaris_qty'] }} porsi terjual · Rp{{ number_format($harian['produk_terlaris_omzet'], 0, ',', '.') }}
                        @else
                            Belum ada produk terjual pada tanggal ini.
                        @endif
                    </p>
                </article>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                {{-- Stok Awal vs Terjual vs Sisa vs Terbuang --}}
                <section class="lg:col-span-6 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] space-y-5">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Stok Awal vs Terjual vs Sisa vs Terbuang</h2>
                        <p class="text-xs text-stone-500">
                            Rekap penggunaan bebek kampung pada tanggal ini (total {{ $harian['stok_awal'] }} ekor).
                            @if ($harian['jam_habis'])
                                Stok habis pukul <strong>{{ $harian['jam_habis'] }}</strong>.
                            @else
                                Stok tidak habis sebelum tutup.
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="rounded-2xl bg-stone-50 border border-stone-200/70 p-3.5 text-center">
                            <p class="text-[11px] font-medium text-stone-500">Stok Awal</p>
                            <p class="mt-1 text-2xl font-extrabold text-stone-900 tabular-nums">{{ $harian['stok_awal'] }}</p>
                            <p class="text-[11px] text-stone-400">ekor</p>
                        </div>
                        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 text-center">
                            <p class="text-[11px] font-medium text-emerald-800">Terjual</p>
                            <p class="mt-1 text-2xl font-extrabold text-[#145335] tabular-nums">{{ $harian['terjual'] }}</p>
                            <p class="text-[11px] text-emerald-700">{{ number_format($harian['persen_terjual'], 1, ',', '.') }}%</p>
                        </div>
                        <div class="rounded-2xl bg-amber-50 border border-amber-200 p-3.5 text-center">
                            <p class="text-[11px] font-medium text-amber-800">Sisa</p>
                            <p class="mt-1 text-2xl font-extrabold text-amber-900 tabular-nums">{{ $harian['sisa'] }}</p>
                            <p class="text-[11px] text-amber-700">{{ number_format($harian['persen_sisa'], 1, ',', '.') }}%</p>
                        </div>
                        <div class="rounded-2xl bg-red-50 border border-red-200 p-3.5 text-center">
                            <p class="text-[11px] font-medium text-red-700">Terbuang</p>
                            <p class="mt-1 text-2xl font-extrabold text-red-700 tabular-nums">{{ $harian['terbuang'] }}</p>
                            <p class="text-[11px] text-red-600">{{ number_format($harian['persen_terbuang'], 1, ',', '.') }}%</p>
                        </div>
                    </div>

                    {{-- Stacked Progress Bar --}}
                    <div>
                        <div class="h-4 w-full rounded-full overflow-hidden flex bg-stone-100">
                            <div class="bg-[#156d42] h-full" style="width: {{ $harian['persen_terjual'] }}%" title="Terjual {{ number_format($harian['persen_terjual'], 1, ',', '.') }}%"></div>
                            <div class="bg-amber-400 h-full" style="width: {{ $harian['persen_sisa'] }}%" title="Sisa {{ number_format($harian['persen_sisa'], 1, ',', '.') }}%"></div>
                            <div class="bg-red-500 h-full" style="width: {{ $harian['persen_terbuang'] }}%" title="Terbuang {{ number_format($harian['persen_terbuang'], 1, ',', '.') }}%"></div>
                        </div>
                        <div class="mt-2.5 flex flex-wrap gap-4 text-xs text-stone-600">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#156d42]"></span> Terjual ({{ $harian['terjual'] }} ekor)</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span> Sisa Tutup ({{ $harian['sisa'] }} ekor)</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> Terbuang ({{ $harian['terbuang'] }} ekor)</span>
                        </div>
                    </div>
                </section>

                {{-- Jam Ramai --}}
                <section class="lg:col-span-6 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-stone-900">Jam Ramai</h2>
                            <p class="text-xs text-stone-500">
                                @if ($harian['jam_puncak'])
                                    Puncak pesanan terjadi pukul <strong>{{ $harian['jam_puncak'] }}</strong> ({{ $harian['jumlah_puncak'] }} order)
                                @else
                                    Belum ada order pada rentang jam buka warung.
                                @endif
                            </p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-[#145335]">Puncak</span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($harian['jam_ramai'] as $slot)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-stone-700">{{ $slot['hour'] }}</span>
                                    <span class="font-bold text-stone-900 tabular-nums">{{ $slot['orders'] }} order</span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-stone-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full {{ $slot['pct'] >= 75 ? 'bg-[#156d42]' : 'bg-emerald-400/80' }}"
                                        style="width: {{ $slot['pct'] }}%"
                                    ></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-stone-500">Belum ada data jam ramai.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>

        {{-- TAB MINGGUAN --}}
        <div x-show="tab === 'mingguan'" x-cloak class="space-y-5">
            {{-- Filter Minggu --}}
            <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl bg-white border border-stone-200 p-4">
                <input type="hidden" name="tab" value="mingguan">
                <div>
                    <label for="mulai-laporan" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Mulai minggu</label>
                    <input
                        id="mulai-laporan"
                        type="date"
                        name="mulai"
                        value="{{ $mingguan['mulai'] }}"
                        class="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-sm font-semibold text-stone-900 focus:border-[#156d42] focus:bg-white focus:outline-none"
                    >
                </div>
                <button type="submit" class="rounded-full bg-emerald-hero px-4 py-2 text-sm font-semibold text-white cursor-pointer">Tampilkan</button>
                <span class="text-xs text-stone-500">{{ $mingguan['label_periode'] }}</span>
            </form>

            @if ($mingguan['total'] === 0)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Belum ada omzet pada minggu ini. Pilih tanggal mulai lain atau catat order terlebih dahulu.
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <article class="rounded-3xl bg-emerald-hero text-white p-6 shadow-[0_18px_40px_-24px_rgba(12,77,45,0.6)]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-100">Perbandingan Minggu Lalu</p>
                    <p class="mt-2 text-3xl font-extrabold tabular-nums">Rp{{ number_format($mingguan['total'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-emerald-100/90">
                        @if ($mingguan['perubahan'] !== null)
                            <span class="font-bold text-white">{{ $mingguan['perubahan'] >= 0 ? '+' : '' }}{{ number_format($mingguan['perubahan'], 1, ',', '.') }}%</span>
                            vs minggu lalu (Rp{{ number_format($mingguan['total_minggu_lalu'], 0, ',', '.') }})
                        @else
                            Belum ada data pembanding minggu lalu.
                        @endif
                    </p>
                </article>

                <article class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Hari Terlaris</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#145335]">{{ $mingguan['hari_terbaik']['label'] ?? 'Belum ada' }}</p>
                    <p class="mt-2 text-xs text-stone-500">
                        @if ($mingguan['hari_terbaik'])
                            Omzet Rp{{ number_format($mingguan['hari_terbaik']['omzet'], 0, ',', '.') }} · {{ $mingguan['hari_terbaik']['terjual'] }} ekor terjual
                        @else
                            Belum ada omzet pada minggu ini.
                        @endif
                    </p>
                </article>

                <article class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Hari Terlemah</p>
                    <p class="mt-2 text-2xl font-extrabold text-amber-700">{{ $mingguan['hari_terlemah']['label'] ?? 'Belum ada' }}</p>
                    <p class="mt-2 text-xs text-stone-500">
                        @if ($mingguan['hari_terlemah'])
                            Omzet Rp{{ number_format($mingguan['hari_terlemah']['omzet'], 0, ',', '.') }} · {{ $mingguan['hari_terlemah']['terjual'] }} ekor terjual
                        @else
                            Belum ada omzet pada minggu ini.
                        @endif
                    </p>
                </article>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <article class="rounded-3xl bg-white border border-stone-200/80 p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Rata-rata Sisa Stok</p>
                    <p class="mt-1 text-2xl font-extrabold text-stone-900 tabular-nums">{{ number_format($mingguan['rata_sisa'], 1, ',', '.') }} ekor</p>
                </article>
                <article class="rounded-3xl bg-white border border-stone-200/80 p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Hari Stok Habis</p>
                    <p class="mt-1 text-2xl font-extrabold text-stone-900 tabular-nums">{{ $mingguan['hari_habis'] }} hari</p>
                </article>
            </div>

            <section
                class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]"
                x-data="weeklyChart(@js($mingguan['chart']))"
            >
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Grafik Omzet per Hari (Minggu Ini vs Minggu Lalu)</h2>
                        <p class="text-xs text-stone-500">Pilih tipe diagram dan arahkan kursor ke hari tertentu untuk melihat detail.</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between lg:justify-end gap-4">
                        {{-- Legenda sesuai tipe diagram --}}
                        <div x-show="chartType !== 'doughnut'" class="flex flex-wrap items-center gap-3.5 text-xs font-medium text-stone-600">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-3 h-3 rounded-[4px] bg-[#36725c] border border-[#1d4c3b]"></span>
                                <span>Minggu ini</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-3 h-3 rounded-[4px] bg-[#a7e82a]"></span>
                                <span>Minggu lalu</span>
                            </span>
                            <span x-show="chartType === 'stacked'" class="inline-flex items-center gap-1.5">
                                <span class="w-3 h-3 rounded-[4px] bg-[#eef4f0] border border-stone-200"></span>
                                <span>Target</span>
                            </span>
                        </div>

                        {{-- Pemilih Tipe Diagram --}}
                        <div class="inline-flex rounded-full bg-stone-100 border border-stone-200/80 p-1">
                            <button
                                type="button"
                                @click="setType('stacked')"
                                :class="chartType === 'stacked' ? 'bg-white text-[#145335] shadow-xs font-bold' : 'text-stone-600 hover:text-stone-900 font-medium'"
                                class="rounded-full px-3 py-1 text-xs transition cursor-pointer"
                            >Bertumpuk</button>
                            <button
                                type="button"
                                @click="setType('grouped')"
                                :class="chartType === 'grouped' ? 'bg-white text-[#145335] shadow-xs font-bold' : 'text-stone-600 hover:text-stone-900 font-medium'"
                                class="rounded-full px-3 py-1 text-xs transition cursor-pointer"
                            >Batang</button>
                            <button
                                type="button"
                                @click="setType('line')"
                                :class="chartType === 'line' ? 'bg-white text-[#145335] shadow-xs font-bold' : 'text-stone-600 hover:text-stone-900 font-medium'"
                                class="rounded-full px-3 py-1 text-xs transition cursor-pointer"
                            >Garis</button>
                            <button
                                type="button"
                                @click="setType('doughnut')"
                                :class="chartType === 'doughnut' ? 'bg-white text-[#145335] shadow-xs font-bold' : 'text-stone-600 hover:text-stone-900 font-medium'"
                                class="rounded-full px-3 py-1 text-xs transition cursor-pointer"
                            >Donat</button>
                        </div>
                    </div>
                </div>

                <div class="h-80 w-full">
                    <canvas x-ref="canvas"></canvas>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
