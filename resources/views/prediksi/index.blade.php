@php
    $faktor = $forecast->faktor ?? [];
    $statusLabel = $forecast->jumlah_final_dimasak
        ? 'Diubah manual'
        : ($forecast->prediksi_awal ? 'Prediksi awal' : 'Prediksi sistem');
    $hariTarget = $forecast->tanggal_target->locale('id')->isoFormat('dddd');
    $rataAkurasi = $riwayat->isNotEmpty()
        ? $riwayat->avg(fn (array $row): float => (float) str_replace(['%', ','], ['', '.'], $row['akurasi']))
        : null;
@endphp

<x-layouts.app title="Prediksi Masak Besok">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Prediksi Masak</h1>
                <p class="mt-0.5 text-sm text-stone-500">Rekomendasi jumlah bebek untuk dimasak besok berdasarkan tren harian, cuaca, dan pre-order.</p>
            </div>
        </div>

        {{-- Kartu Rekomendasi Besok + Pilihan Mode --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <section class="lg:col-span-7 rounded-3xl bg-emerald-hero text-white p-6 sm:p-7 shadow-[0_20px_45px_-24px_rgba(12,77,45,0.65)] flex flex-col justify-between">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/15 border border-white/20 px-3 py-0.5 text-xs font-semibold">{{ $statusLabel }}</span>
                        <h2 class="mt-3 text-lg font-bold text-white/95">Rekomendasi Masak Besok ({{ $hariTarget }})</h2>
                    </div>

                    <button
                        type="button"
                        @click="$dispatch('open-modal', 'edit-prediction-page')"
                        class="rounded-full bg-white text-[#145335] px-4 py-2 text-xs font-bold hover:bg-emerald-50 transition cursor-pointer"
                    >Ubah angka</button>
                </div>

                <div class="my-5 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <div class="flex items-baseline gap-2.5">
                            <span class="text-5xl sm:text-6xl font-extrabold tabular-nums">{{ $forecast->prediksi_final }}</span>
                            <span class="text-xl font-bold text-emerald-100">ekor</span>
                        </div>
                        <p class="mt-2 text-sm text-emerald-100">
                            Rentang rekomendasi: <strong class="text-white">{{ $forecast->rentang_min }}–{{ $forecast->rentang_max }} ekor</strong>
                        </p>
                    </div>

                    <div class="rounded-2xl bg-black/20 border border-white/10 px-4 py-3 text-xs max-w-xs">
                        <p class="font-bold text-white">Mode {{ $forecast->mode->label() }}</p>
                        <p class="mt-1 text-emerald-100/90">{{ $forecast->mode->description() }}</p>
                    </div>
                </div>

                {{-- Pilihan Mode: Hemat / Seimbang / Aman --}}
                <div class="pt-4 border-t border-white/15">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-200 mb-2.5">Pilih Mode Risiko</p>
                    <form method="POST" action="{{ route('prediksi.mode') }}" class="grid grid-cols-3 gap-2.5">
                        @csrf
                        @foreach ($riskModes as $mode)
                            <button
                                type="submit"
                                name="mode_risiko"
                                value="{{ $mode->value }}"
                                class="rounded-2xl px-3 py-2.5 text-left transition cursor-pointer {{ $forecast->mode === $mode ? 'bg-white text-[#145335] shadow-md' : 'bg-white/10 text-white hover:bg-white/20' }}"
                            >
                                <span class="block text-sm font-extrabold">{{ $mode->label() }}</span>
                                <span class="block text-[11px] opacity-80">Buffer {{ number_format($mode->bufferPercentage() * 100, 0, ',', '.') }}%</span>
                            </button>
                        @endforeach
                    </form>
                </div>
            </section>

            {{-- Faktor Penyebab --}}
            <section class="lg:col-span-5 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] space-y-4">
                <div>
                    <h2 class="text-base font-bold text-stone-900">Faktor Penyebab</h2>
                    <p class="text-xs text-stone-500">Rincian kontribusi terhadap angka <strong>{{ $forecast->prediksi_final }} ekor</strong>.</p>
                </div>

                <div class="space-y-2.5 text-sm">
                    <div class="flex items-center justify-between rounded-2xl bg-stone-50 border border-stone-100 px-4 py-2.5">
                        <div>
                            <p class="font-bold text-stone-900">Hari ({{ $hariTarget }})</p>
                            <p class="text-xs text-stone-500">Rata-rata berbobot 4 minggu terakhir</p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-[#145335]">{{ number_format((float) ($faktor['baseline'] ?? 0), 0, ',', '.') }} ekor</span>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl bg-stone-50 border border-stone-100 px-4 py-2.5">
                        <div>
                            <p class="font-bold text-stone-900">Cuaca ({{ $dampakCuaca['label'] }})</p>
                            <p class="text-xs text-stone-500">{{ $dampakCuaca['keterangan'] }}</p>
                        </div>
                        <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-bold text-sky-800">×{{ number_format((float) ($faktor['cuaca'] ?? 1), 2, ',', '.') }}</span>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl bg-stone-50 border border-stone-100 px-4 py-2.5">
                        <div>
                            <p class="font-bold text-stone-900">Hari Khusus</p>
                            <p class="text-xs text-stone-500">{{ (float) ($faktor['hari_khusus'] ?? 1) > 1 ? 'Ada tanggal merah / event khusus' : 'Tidak ada tanggal merah / event' }}</p>
                        </div>
                        <span class="rounded-full bg-stone-200 px-2.5 py-0.5 text-xs font-bold text-stone-700">×{{ number_format((float) ($faktor['hari_khusus'] ?? 1), 2, ',', '.') }}</span>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl bg-stone-50 border border-stone-100 px-4 py-2.5">
                        <div>
                            <p class="font-bold text-stone-900">Pre-order Masuk</p>
                            <p class="text-xs text-stone-500">Sudah dipesan pelanggan</p>
                        </div>
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">+{{ (int) ($faktor['preorder'] ?? 0) }} ekor</span>
                    </div>

                    @if ((int) ($faktor['koreksi_tersensor'] ?? 0) > 0)
                        <div class="flex items-center justify-between rounded-2xl bg-stone-50 border border-stone-100 px-4 py-2.5">
                            <div>
                                <p class="font-bold text-stone-900">Koreksi Tersensor</p>
                                <p class="text-xs text-stone-500">Minggu lalu habis sebelum tutup</p>
                            </div>
                            <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-800">+{{ (int) $faktor['koreksi_tersensor'] }} ekor</span>
                        </div>
                    @endif

                    <div class="flex items-center justify-between rounded-2xl bg-emerald-50/70 border border-emerald-200 px-4 py-2.5">
                        <div>
                            <p class="font-bold text-emerald-950">Buffer Mode {{ $forecast->mode->label() }}</p>
                            <p class="text-xs text-emerald-700">Cadangan agar tidak cepat habis</p>
                        </div>
                        <span class="rounded-full bg-[#156d42] px-2.5 py-0.5 text-xs font-bold text-white">+{{ (int) ($faktor['buffer'] ?? 0) }} ekor</span>
                    </div>
                </div>

                @if (! empty($forecast->alasan))
                    <ul class="space-y-1.5 rounded-2xl bg-stone-50 border border-stone-100 px-4 py-3 text-xs text-stone-600">
                        @foreach ($forecast->alasan as $alasan)
                            <li>• {{ $alasan }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Grafik Prediksi vs Aktual & Tabel Akurasi --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <section class="lg:col-span-6 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-stone-900">Grafik Prediksi vs Aktual</h2>
                    <p class="text-xs text-stone-500">Perbandingan angka rekomendasi dengan bebek yang benar-benar terjual.</p>
                </div>
                <div class="h-64 w-full" x-data="predictionChart(@js($chartData))">
                    <canvas x-ref="canvas"></canvas>
                </div>
            </section>

            <section class="lg:col-span-6 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Tabel Akurasi Prediksi</h2>
                        <p class="text-xs text-stone-500">
                            @if ($rataAkurasi !== null)
                                Rata-rata akurasi {{ $riwayat->count() }} prediksi terakhir: <strong>{{ number_format($rataAkurasi, 1, ',', '.') }}%</strong>
                            @else
                                Belum ada prediksi yang dievaluasi.
                            @endif
                        </p>
                    </div>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-[#145335]">Evaluasi</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-stone-100 text-[11px] font-bold uppercase tracking-wider text-stone-400">
                                <th class="py-2.5 pr-3">Tanggal</th>
                                <th class="py-2.5 px-2 text-right">Prediksi</th>
                                <th class="py-2.5 px-2 text-right">Aktual</th>
                                <th class="py-2.5 px-2 text-right">Selisih</th>
                                <th class="py-2.5 pl-2 text-right">Akurasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 text-sm">
                            @forelse ($riwayat as $row)
                                <tr class="hover:bg-stone-50/70">
                                    <td class="py-3 pr-3 font-medium text-stone-900">{{ $row['tanggal'] }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-stone-600">{{ $row['prediksi'] }}e</td>
                                    <td class="py-3 px-2 text-right tabular-nums font-bold text-stone-900">{{ $row['aktual'] }}e</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-xs text-stone-600">{{ $row['selisih'] }}</td>
                                    <td class="py-3 pl-2 text-right">
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-[#145335]">{{ $row['akurasi'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-sm text-stone-500">
                                        Belum ada data evaluasi. Isi aktual terjual pada hari yang sudah lewat untuk melihat akurasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Modal Ubah Angka --}}
        <x-modal name="edit-prediction-page" title="Ubah Angka Prediksi Besok" maxWidth="max-w-md">
            <form method="POST" action="{{ route('prediksi.angka-final', $forecast) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="pred-target" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-2">Target Masak Besok (ekor)</label>
                    <input
                        id="pred-target"
                        type="number"
                        name="jumlah_final_dimasak"
                        min="1"
                        max="1000"
                        value="{{ old('jumlah_final_dimasak', $forecast->prediksi_final) }}"
                        class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3 text-lg font-bold text-stone-900 focus:border-[#156d42] focus:bg-white focus:outline-none"
                    >
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="$dispatch('close-modal')" class="rounded-full border border-stone-200 px-4 py-2 text-sm font-semibold text-stone-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-full bg-emerald-hero px-5 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Angka</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
