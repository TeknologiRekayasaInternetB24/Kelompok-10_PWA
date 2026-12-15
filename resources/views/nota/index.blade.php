<x-layouts.app title="Upload Nota (OCR)">
    <div
        x-data="notaUpload({
            reviewUrl: @js(route('nota.review')),
            storeUrl: @js(route('nota.store')),
            contohUrl: @js(route('nota.contoh')),
            csrf: @js(csrf_token()),
        })"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Upload Nota (OCR)</h1>
                <p class="mt-0.5 text-sm text-stone-500">Unggah foto struk atau nota tulis tangan untuk diubah otomatis menjadi data order.</p>
            </div>

            <a
                href="{{ route('nota.review') }}"
                @click.prevent="useSample()"
                class="inline-flex items-center gap-2 rounded-full border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-stone-800 hover:bg-stone-50 transition"
            >
                <span>Coba Nota Contoh →</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Area Seret-Lepas & Pilih File --}}
            <section class="lg:col-span-7 rounded-3xl bg-white border border-stone-200/80 p-6 sm:p-7 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <div
                    @dragover.prevent="dragging = true"
                    @dragleave.prevent="dragging = false"
                    @drop.prevent="handleDrop($event)"
                    :class="dragging ? 'border-[#156d42] bg-emerald-50/70' : 'border-stone-300 bg-stone-50/70 hover:bg-stone-50'"
                    class="rounded-3xl border-2 border-dashed p-8 sm:p-10 text-center transition"
                >
                    <div class="mx-auto w-14 h-14 rounded-2xl bg-emerald-100 text-[#145335] flex items-center justify-center">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    </div>

                    <h2 class="mt-4 text-lg font-bold text-stone-900">Seret &amp; lepas file nota di sini</h2>
                    <p class="mt-1 text-sm text-stone-500">Mendukung format <strong>JPG, PNG, atau PDF</strong> hingga 10 MB.</p>

                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <label class="inline-flex items-center gap-2 rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer">
                            <span>Pilih File Nota</span>
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                class="sr-only"
                                @change="pick($event)"
                            >
                        </label>

                        <label class="sm:hidden inline-flex items-center gap-2 rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1h-3z"/><circle cx="12" cy="13" r="3.5"/></svg>
                            <span>Ambil Foto</span>
                            <input
                                type="file"
                                accept="image/*"
                                capture="environment"
                                class="sr-only"
                                @change="pick($event)"
                            >
                        </label>

                        <button
                            type="button"
                            @click="useSample()"
                            class="rounded-full border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-100 transition cursor-pointer"
                        >
                            Coba Pakai Nota Contoh
                        </button>
                    </div>
                </div>

                {{-- Pesan gagal unggah (mis. berkas terlalu besar / koneksi putus) --}}
                <div
                    x-show="pesan && stage === 'idle'"
                    x-cloak
                    class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                    role="alert"
                >
                    <span x-text="pesan"></span>
                </div>

                {{-- Status Proses OCR --}}
                <div x-show="stage !== 'idle'" x-cloak class="mt-6 rounded-2xl border border-stone-200 bg-stone-50/80 p-5 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-stone-900" x-text="fileName"></p>
                            <p class="text-xs text-stone-500 mt-0.5">
                                <span x-show="stage === 'uploading'">1/3 · Mengunggah berkas nota...</span>
                                <span x-show="stage === 'reading'">2/3 · Membaca baris teks &amp; angka (OCR)...</span>
                                <span x-show="stage === 'matching'">3/3 · Mencocokkan nama menu {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}...</span>
                                <span x-show="stage === 'done' && !gagal" class="text-[#156d42] font-semibold" x-text="`Selesai! ${jumlahBaris} baris terdeteksi.`"></span>
                                <span x-show="stage === 'done' && gagal" class="text-amber-700 font-semibold">Nota gagal dibaca. Anda dapat mengisi baris menu secara manual.</span>
                            </p>
                        </div>

                        <span class="text-sm font-extrabold text-[#145335] tabular-nums" x-text="`${progress}%`"></span>
                    </div>

                    <div class="h-3 w-full rounded-full bg-stone-200 overflow-hidden">
                        <div
                            class="h-full rounded-full bg-emerald-hero transition-all duration-300"
                            :style="`width: ${progress}%`"
                        ></div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div :class="progress >= 20 ? 'bg-emerald-100 text-[#145335] font-semibold' : 'bg-white text-stone-400'" class="rounded-xl px-3 py-2 text-center border border-stone-200/60">
                            1. Unggah File
                        </div>
                        <div :class="progress >= 55 ? 'bg-emerald-100 text-[#145335] font-semibold' : 'bg-white text-stone-400'" class="rounded-xl px-3 py-2 text-center border border-stone-200/60">
                            2. Baca OCR
                        </div>
                        <div :class="progress >= 100 ? 'bg-emerald-100 text-[#145335] font-semibold' : 'bg-white text-stone-400'" class="rounded-xl px-3 py-2 text-center border border-stone-200/60">
                            3. Siap Review
                        </div>
                    </div>

                    <div x-show="pesan" x-cloak class="rounded-xl border px-3.5 py-2.5 text-xs" :class="gagal ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-emerald-200 bg-emerald-50 text-emerald-900'">
                        <span x-text="pesan"></span>
                    </div>

                    <div x-show="stage === 'done'" class="flex flex-wrap items-center justify-end gap-2.5 pt-1">
                        <button
                            type="button"
                            @click="reset()"
                            class="rounded-full border border-stone-300 bg-white px-4 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer"
                        >Unggah Ulang</button>
                        <a
                            :href="reviewUrl"
                            class="rounded-full bg-emerald-hero px-5 py-2 text-xs font-semibold text-white shadow-sm hover:opacity-95 transition"
                        >Lanjut ke Halaman Review →</a>
                    </div>
                </div>
            </section>

            {{-- Panduan Singkat & Contoh Proses --}}
            <aside class="lg:col-span-5 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] flex flex-col justify-between space-y-5">
                <div>
                    <h2 class="text-base font-bold text-stone-900">Cara Kerja Scan Nota</h2>
                    <p class="mt-1 text-xs text-stone-500">Dirancang untuk kasir warung yang masih mencatat bon kertas.</p>

                    <ol class="mt-5 space-y-4">
                        <li class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-emerald-100 text-[#145335] text-xs font-extrabold flex items-center justify-center shrink-0">1</span>
                            <div>
                                <p class="text-sm font-bold text-stone-900">Foto atau pilih PDF nota</p>
                                <p class="text-xs text-stone-500">Pastikan pencahayaan cukup dan angka jumlah terlihat jelas.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-emerald-100 text-[#145335] text-xs font-extrabold flex items-center justify-center shrink-0">2</span>
                            <div>
                                <p class="text-sm font-bold text-stone-900">Sistem membaca &amp; menandai baris ragu</p>
                                <p class="text-xs text-stone-500">Tulisan yang kurang jelas otomatis diberi warna kuning dan label <strong>"Periksa"</strong>.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-emerald-100 text-[#145335] text-xs font-extrabold flex items-center justify-center shrink-0">3</span>
                            <div>
                                <p class="text-sm font-bold text-stone-900">Review 2 kolom lalu simpan jadi order</p>
                                <p class="text-xs text-stone-500">Perbaiki angka jika perlu, lalu klik "Simpan jadi order".</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
                    <p class="font-bold">Contoh Status Baris Tidak Yakin</p>
                    <p class="mt-1">Baris seperti <em>"Bbk Bkr Mdu x2"</em> dengan skor keyakinan 68% akan disorot kuning agar kasir cepat memverifikasi sebelum disimpan.</p>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.app>
