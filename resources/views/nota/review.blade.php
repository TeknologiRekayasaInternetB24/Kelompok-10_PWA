<x-layouts.app title="Review Hasil Nota (OCR)">
    <div
        x-data="notaReview(
            @js($rows),
            @js(route('orders.index')),
            @js($upload->exists ? route('nota.simpan', $upload) : ''),
            @js(csrf_token()),
            @js($tanggalOrder),
            @js($orderTypes),
            @js($products->map(fn ($product) => ['nama' => $product->nama, 'harga' => (int) $product->harga])->values()),
            @js($previewUrl),
            @js($upload->mime === 'application/pdf'),
            @js($upload->original_name),
            @js($upload->exists ? $upload->getKey() : null),
            @js($pelangganOrder)
        )"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Review Hasil Bacaan Nota</h1>
                    <span
                        x-show="uncertainCount > 0"
                        class="rounded-full bg-amber-100 border border-amber-300 px-3 py-0.5 text-xs font-bold text-amber-900"
                        x-text="`${uncertainCount} baris perlu diperiksa`"
                    ></span>
                    @if (in_array($sumber ?? 'rule', ['llm', 'vision'], true))
                        <span
                            class="rounded-full bg-sky-100 border border-sky-300 px-3 py-0.5 text-xs font-bold text-sky-900"
                            title="Format nota tidak dikenali parser, jadi dibaca ulang dengan AI. Tetap periksa hasilnya."
                        >Dibaca AI</span>
                    @endif
                </div>
                <p class="mt-0.5 text-sm text-stone-500">Periksa kesesuaian pratinjau nota di kiri dengan tabel hasil bacaan di kanan sebelum disimpan. Tanggal order: <strong>{{ \Carbon\Carbon::parse($tanggalOrder)->locale('id')->translatedFormat('d F Y') }}</strong>.</p>
            </div>

            <a
                href="{{ route('nota.index') }}"
                class="inline-flex items-center gap-2 rounded-full border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50 transition"
            >← Unggah Nota Lain</a>
        </div>

        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($uploadError)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {{ $uploadError }} Anda tetap dapat mengisi tabel menu secara manual di bawah.
            </div>
        @endif

        {{-- Layout 2 Kolom di Desktop --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Kiri: Pratinjau Gambar Nota --}}
            <section class="lg:col-span-5 rounded-3xl bg-white border border-stone-200/80 p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-sm font-bold text-stone-900">Pratinjau Nota</h2>
                        <p class="text-xs text-stone-500" x-text="fileName"></p>
                    </div>
                    @if ($berkasUrl)
                        <a
                            href="{{ $berkasUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1 text-[11px] font-bold text-[#145335] hover:bg-emerald-100 transition"
                        >Buka file asli ↗</a>
                    @else
                        <span class="rounded-full bg-stone-100 px-2.5 py-1 text-[11px] font-semibold text-stone-600">Asli</span>
                    @endif
                </div>

                {{-- Jika user upload gambar asli --}}
                <template x-if="previewDataUrl">
                    <div class="rounded-2xl border border-stone-200 bg-stone-100 overflow-hidden">
                        <img :src="previewDataUrl" alt="Pratinjau nota yang diunggah" class="w-full max-h-[520px] object-contain mx-auto">
                    </div>
                </template>

                {{-- Jika pakai contoh nota kertas warung --}}
                <template x-if="!previewDataUrl && !pdf">
                    <div class="rounded-2xl border border-stone-200 bg-[#FAF6EE] p-6 font-mono text-xs text-stone-800 space-y-4 shadow-inner">
                        <div class="text-center border-b border-dashed border-stone-400 pb-3">
                            <p class="text-base font-bold tracking-wide">WARUNG {{ strtoupper(config('catat_bebek.usaha.nama', 'Catat Bebek')) }}</p>
                            <p class="text-[11px] text-stone-500">Jl. Kaliurang KM 7, Sleman</p>
                            <p class="text-[11px] text-stone-500 mt-1">Nota #18 · Sabtu, 18:45 WIB</p>
                        </div>

                        <div class="space-y-2.5">
                            <div class="flex justify-between">
                                <span>Bebek Goreng Ori x2</span>
                                <span>70.000</span>
                            </div>
                            <div class="flex justify-between bg-amber-200/60 px-1.5 py-0.5 rounded">
                                <span class="italic">Bbk Bkr Mdu (?) x1</span>
                                <span>39.000</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Bebek Sambal Ijo x2</span>
                                <span>74.000</span>
                            </div>
                            <div class="flex justify-between bg-amber-200/60 px-1.5 py-0.5 rounded">
                                <span class="italic">Es Teh Mns x4 (?)</span>
                                <span>20.000</span>
                            </div>
                        </div>

                        <div class="border-t border-dashed border-stone-400 pt-3 flex justify-between font-bold text-sm">
                            <span>TOTAL NOTA</span>
                            <span>Rp203.000</span>
                        </div>

                        <p class="text-[10px] text-stone-500 text-center pt-2">
                            Area yang disorot menandakan tulisan tinta pudar / terlipat pada kertas bon.
                        </p>
                    </div>
                </template>

                <template x-if="pdf">
                    <div class="rounded-2xl border border-stone-200 bg-stone-50 p-6 text-sm text-stone-600">
                        Pratinjau PDF belum tersedia di browser. Gunakan tabel hasil bacaan di kanan untuk memeriksa menu.
                    </div>
                </template>
            </section>

            {{-- Kanan: Tabel Hasil Bacaan yang Bisa Diedit --}}
            <section class="lg:col-span-7 rounded-3xl bg-white border border-stone-200/80 p-5 sm:p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Hasil Bacaan OCR (Bisa Diedit)</h2>
                        <p class="text-xs text-stone-500">Hanya baris menu yang ditampilkan; header, total, dan footer nota diabaikan. Baris kuning menandakan sistem tidak yakin — silakan cek dan perbaiki.</p>
                    </div>
                    <button
                        type="button"
                        @click="addRow()"
                        class="self-start rounded-full border border-stone-200 px-3.5 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer"
                    >+ Tambah Baris</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-stone-200 text-[11px] font-bold uppercase tracking-wider text-stone-400">
                                <th class="py-2.5 pr-3">Menu / Produk</th>
                                <th class="py-2.5 px-2 w-20">Qty</th>
                                <th class="py-2.5 px-2 w-32">Harga (Rp)</th>
                                <th class="py-2.5 px-2 text-right">Subtotal</th>
                                <th class="py-2.5 pl-2 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 text-sm">
                            <template x-for="row in rows" :key="row.id">
                                <tr :class="row.uncertain ? 'bg-amber-50/90' : 'bg-white'" class="transition">
                                    <td class="py-3 pr-3 align-top">
                                        <input
                                            type="text"
                                            list="menu-choices"
                                            x-model="row.name"
                                            class="w-full rounded-xl border px-3 py-1.5 text-sm font-medium focus:outline-none"
                                            :class="row.uncertain ? 'border-amber-300 bg-white focus:border-amber-500' : 'border-stone-200 bg-stone-50 focus:border-[#156d42] focus:bg-white'"
                                        >
                                        <p class="mt-1 text-[11px]" :class="row.uncertain ? 'text-amber-800 font-medium' : 'text-stone-400'" x-text="row.note"></p>
                                    </td>
                                    <td class="py-3 px-2 align-top">
                                        <input
                                            type="number"
                                            min="1"
                                            x-model="row.qty"
                                            class="w-full rounded-xl border px-2.5 py-1.5 text-sm font-bold text-center tabular-nums focus:outline-none"
                                            :class="row.uncertain ? 'border-amber-300 bg-white' : 'border-stone-200 bg-stone-50'"
                                        >
                                    </td>
                                    <td class="py-3 px-2 align-top">
                                        <input
                                            type="number"
                                            min="0"
                                            step="500"
                                            x-model="row.price"
                                            class="w-full rounded-xl border px-2.5 py-1.5 text-sm font-semibold tabular-nums focus:outline-none"
                                            :class="row.uncertain ? 'border-amber-300 bg-white' : 'border-stone-200 bg-stone-50'"
                                        >
                                    </td>
                                    <td class="py-3 px-2 align-top text-right font-bold text-stone-900 tabular-nums whitespace-nowrap" x-text="rupiah(row.qty * row.price)"></td>
                                    <td class="py-3 pl-2 align-top text-right">
                                        <div class="flex flex-col items-end gap-1.5">
                                            <template x-if="row.uncertain">
                                                <button
                                                    type="button"
                                                    @click="markVerified(row)"
                                                    title="Klik jika angka sudah benar"
                                                    class="inline-flex items-center gap-1 rounded-full bg-amber-200/90 border border-amber-400 px-2.5 py-0.5 text-[11px] font-bold text-amber-950 hover:bg-amber-300 cursor-pointer"
                                                >
                                                    <span>⚠ Periksa</span>
                                                </button>
                                            </template>
                                            <template x-if="!row.uncertain">
                                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-[#145335]">✓ Yakin</span>
                                            </template>
                                            <button
                                                type="button"
                                                @click="removeRow(row.id)"
                                                class="text-[11px] text-stone-400 hover:text-red-600 cursor-pointer"
                                            >Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <datalist id="menu-choices">
                        @foreach ($products as $product)
                            <option value="{{ $product->nama }}"></option>
                        @endforeach
                    </datalist>
                </div>

                {{-- Detail Tambahan Order --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-stone-100">
                    <div>
                        <label class="block text-xs font-semibold text-stone-500 mb-1">Tipe Order</label>
                        <select x-model="orderType" class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                            @foreach ($orderTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-500 mb-1">Metode Bayar</label>
                        <select x-model="payment" class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                            <option value="Tunai">Tunai</option>
                            <option value="QRIS">QRIS</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-500 mb-1">Nama / Catatan</label>
                        <input type="text" x-model="customer" class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                    </div>
                </div>

                {{-- Ringkasan Total & Tombol Simpan jadi order / Batal --}}
                <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-emerald-800">Total Nota Terbaca</p>
                        <p class="text-2xl font-extrabold text-[#145335] tabular-nums" x-text="rupiah(total)"></p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <a
                            href="{{ route('nota.index') }}"
                            class="rounded-full border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50 transition"
                        >Batal</a>
                        <button
                            type="button"
                            @click="saveAsOrder()"
                            :disabled="rows.length === 0"
                            class="rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                        >Simpan jadi order</button>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
