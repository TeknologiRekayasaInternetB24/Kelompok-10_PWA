@php
    $rekap = $riwayat->map(fn ($row) => [
        'tanggal' => $row->tanggal->toDateString(),
        'terjual' => $row->terjual,
        'sisa' => $row->sisa,
    ])->values()->all();

    $stokForm = [
        'tanggal' => old('tanggal', today()->toDateString()),
        'stok_awal' => old('stok_awal', $stokHariIni?->stok_awal ?? 0),
        'terbuang' => old('terbuang', $stokHariIni?->terbuang ?? 0),
        'alasan_terbuang' => old('alasan_terbuang', $stokHariIni?->alasan_terbuang ?? ''),
    ];

    $stokAwalTerakhir = $stokTerakhir?->stok_awal ?? 0;
    $sisaTerakhir = $stokTerakhir?->sisa ?? 0;
@endphp

<x-layouts.app title="Stok Harian">
    <div
        x-data="stockPage({
            form: @js($stokForm),
            rekap: @js($rekap),
            latest: {
                remaining: {{ $sisaTerakhir }},
                initial: {{ $stokAwalTerakhir }},
            }
        })"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Stok Harian</h1>
                <p class="mt-0.5 text-sm text-stone-500">Catat stok awal, sisa saat warung tutup, dan bebek terbuang beserta alasannya.</p>
            </div>
            <a
                href="{{ route('prediksi.index') }}"
                class="inline-flex items-center gap-2 rounded-full bg-emerald-hero px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:opacity-95 transition"
            >Lihat Rekomendasi Besok →</a>
        </div>

        {{-- Peringatan Stok Menipis --}}
        <div
            x-show="isLowStock"
            x-cloak
            class="rounded-3xl border border-red-200 bg-red-50/90 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            role="alert"
        >
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center shrink-0 font-extrabold">!</span>
                <div>
                    <p class="text-sm font-bold text-red-900">Peringatan Stok Menipis (<span x-text="remainingPct"></span>% tersisa)</p>
                    <p class="text-xs text-red-700 mt-0.5">
                        Catatan terbaru menunjukkan sisa <strong x-text="latest.remaining"></strong> ekor dari stok awal <strong x-text="latest.initial"></strong> ekor. Segera siapkan bahan untuk masak besok.
                    </p>
                </div>
            </div>
            <a href="{{ route('prediksi.index') }}" class="shrink-0 rounded-full bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700 transition">
                Cek Kebutuhan Besok
            </a>
        </div>

        {{-- Layout 2 Kolom: Form Input Stok & Tabel Riwayat --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Kiri: Form Input Stok --}}
            <section class="lg:col-span-5 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <h2 class="text-base font-bold text-stone-900">Catat Stok Hari Ini</h2>
                <p class="mt-0.5 text-xs text-stone-500">Isi stok awal pagi dan hitung ulang saat tutup warung.</p>

                <form method="POST" action="{{ route('stok.store') }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="stok-date" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Tanggal</label>
                        <input
                            id="stok-date"
                            type="date"
                            name="tanggal"
                            x-model="form.tanggal"
                            required
                            class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-medium focus:border-[#156d42] focus:bg-white focus:outline-none"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="stok-initial" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Stok Awal (ekor)</label>
                            <input
                                id="stok-initial"
                                type="number"
                                name="stok_awal"
                                min="1"
                                required
                                x-model.number="form.stok_awal"
                                class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-bold tabular-nums focus:border-[#156d42] focus:bg-white focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="stok-remaining" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Sisa Saat Tutup</label>
                            <input
                                id="stok-remaining"
                                type="text"
                                :value="`${remaining} ekor`"
                                readonly
                                class="w-full rounded-2xl border border-stone-200 bg-stone-100 px-3.5 py-2.5 text-sm font-bold tabular-nums text-stone-700 focus:outline-none"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="stok-wasted" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Terbuang (ekor)</label>
                            <input
                                id="stok-wasted"
                                type="number"
                                name="terbuang"
                                min="0"
                                required
                                x-model.number="form.terbuang"
                                class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-bold tabular-nums focus:border-[#156d42] focus:bg-white focus:outline-none"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="stok-reason" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Alasan Terbuang</label>
                            <input
                                id="stok-reason"
                                type="text"
                                name="alasan_terbuang"
                                list="waste-reasons"
                                x-model="form.alasan_terbuang"
                                placeholder="Contoh: Gosong / sisa tidak layak"
                                class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-[#156d42] focus:bg-white focus:outline-none"
                            >
                            <datalist id="waste-reasons">
                                <option value="Gosong saat penggorengan"></option>
                                <option value="Sisa tidak layak jual"></option>
                                <option value="Jatuh / rusak di dapur"></option>
                                <option value="Kualitas bahan kurang baik"></option>
                            </datalist>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200/80 px-4 py-3 flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-900">Estimasi Terjual Hari Ini</span>
                        <span class="text-lg font-extrabold text-[#145335] tabular-nums" x-text="`${sold} ekor`"></span>
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-full bg-emerald-hero px-6 py-3 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer"
                    >Simpan Catatan Stok</button>
                </form>
            </section>

            {{-- Kanan: Tabel Riwayat Stok Harian --}}
            <section class="lg:col-span-7 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Riwayat Stok Harian</h2>
                        <p class="text-xs text-stone-500">Perbandingan stok awal, terjual, sisa tutup, dan bebek terbuang.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-stone-100 text-[11px] font-bold uppercase tracking-wider text-stone-400">
                                <th class="py-3 pr-3">Tanggal</th>
                                <th class="py-3 px-2 text-right">Awal</th>
                                <th class="py-3 px-2 text-right">Terjual</th>
                                <th class="py-3 px-2 text-right">Sisa</th>
                                <th class="py-3 px-2 text-right">Terbuang</th>
                                <th class="py-3 pl-3">Alasan &amp; Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 text-sm">
                            @forelse ($riwayat as $row)
                                <tr class="hover:bg-stone-50/70 transition">
                                    <td class="py-3.5 pr-3 font-semibold text-stone-900 whitespace-nowrap">{{ $row->tanggal->translatedFormat('d M Y') }}</td>
                                    <td class="py-3.5 px-2 text-right tabular-nums text-stone-700">{{ $row->stok_awal }}e</td>
                                    <td class="py-3.5 px-2 text-right tabular-nums font-bold text-[#145335]">{{ $row->terjual }}e</td>
                                    <td class="py-3.5 px-2 text-right tabular-nums">
                                        <span
                                            @class([
                                                'inline-flex rounded-full px-2 py-0.5 text-xs font-bold',
                                                'bg-red-100 text-red-700' => $row->persentase_sisa <= 20,
                                                'bg-stone-100 text-stone-700' => $row->persentase_sisa > 20,
                                            ])
                                        >{{ $row->sisa }}e</span>
                                    </td>
                                    <td class="py-3.5 px-2 text-right tabular-nums text-stone-600">{{ $row->terbuang }}e</td>
                                    <td class="py-3.5 pl-3 text-xs text-stone-500">{{ $row->alasan_terbuang ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-sm text-stone-500">
                                        Belum ada catatan stok. Simpan stok awal hari ini untuk memulai.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
