<x-layouts.app title="Pengaturan">
    <div x-data="{ tab: 'usaha' }" class="space-y-6">
        {{-- Header --}}
        <div>
            <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Pengaturan</h1>
            <p class="mt-0.5 text-sm text-stone-500">Atur identitas warung, preferensi mode prediksi, hari libur/event, serta daftar produk.</p>
        </div>

        {{-- Navigasi Tab: Usaha, Prediksi, Produk --}}
        <div class="inline-flex flex-wrap rounded-full bg-white border border-stone-200 p-1 shadow-xs">
            <button
                type="button"
                @click="tab = 'usaha'"
                :class="tab === 'usaha' ? 'bg-emerald-hero text-white shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                class="rounded-full px-5 py-2 text-sm font-semibold transition cursor-pointer"
            >Usaha</button>
            <button
                type="button"
                @click="tab = 'prediksi'"
                :class="tab === 'prediksi' ? 'bg-emerald-hero text-white shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                class="rounded-full px-5 py-2 text-sm font-semibold transition cursor-pointer"
            >Prediksi</button>
            <button
                type="button"
                @click="tab = 'produk'"
                :class="tab === 'produk' ? 'bg-emerald-hero text-white shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                class="rounded-full px-5 py-2 text-sm font-semibold transition cursor-pointer"
            >Produk</button>
        </div>

        {{-- TAB 1: USAHA --}}
        <section x-show="tab === 'usaha'" class="rounded-3xl bg-white border border-stone-200/80 p-6 sm:p-7 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] max-w-3xl">
            <h2 class="text-base font-bold text-stone-900">Profil Usaha</h2>
            <p class="text-xs text-stone-500 mt-0.5">Informasi dasar warung yang tampil di laporan dan perkiraan cuaca lokasi.</p>

            <form method="POST" action="{{ route('pengaturan.usaha') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="biz-name" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Nama Usaha</label>
                    <input id="biz-name" type="text" name="nama_usaha" value="{{ old('nama_usaha', $setting?->nama_usaha ?? config('catat_bebek.usaha.nama')) }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm font-medium focus:border-[#156d42] focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label for="biz-loc" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Lokasi Warung</label>
                    <input id="biz-loc" type="text" name="location_name" value="{{ old('location_name', $setting?->location_name) }}" placeholder="Contoh: Sleman, Yogyakarta" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm font-medium focus:border-[#156d42] focus:bg-white focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="biz-open" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Jam Buka</label>
                        <input id="biz-open" type="time" name="jam_buka" value="{{ old('jam_buka', $setting?->jam_buka ?? config('catat_bebek.usaha.jam_buka')) }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm font-medium focus:border-[#156d42] focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label for="biz-close" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Jam Tutup</label>
                        <input id="biz-close" type="time" name="jam_tutup" value="{{ old('jam_tutup', $setting?->jam_tutup ?? config('catat_bebek.usaha.jam_tutup')) }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm font-medium focus:border-[#156d42] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer">
                        Simpan Profil Usaha
                    </button>
                </div>
            </form>
        </section>

        {{-- TAB 2: PREDIKSI --}}
        <div x-show="tab === 'prediksi'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <section class="lg:col-span-5 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <h2 class="text-base font-bold text-stone-900">Mode Risiko Default</h2>
                <p class="text-xs text-stone-500 mt-0.5">Menentukan seberapa besar buffer stok yang disarankan sistem setiap hari.</p>

                <form method="POST" action="{{ route('pengaturan.prediksi') }}" class="mt-5 space-y-3">
                    @csrf
                    @foreach ($riskModes as $mode)
                        <label class="flex items-start gap-3 rounded-2xl border p-3.5 cursor-pointer" :class="'{{ $setting?->mode_risiko?->value ?? 'seimbang' }}' === '{{ $mode->value }}' ? 'border-[#156d42] bg-emerald-50/70' : 'border-stone-200'">
                            <input type="radio" name="mode_risiko" value="{{ $mode->value }}" @checked(($setting?->mode_risiko?->value ?? 'seimbang') === $mode->value) class="mt-1 text-[#156d42]">
                            <div>
                                <p class="text-sm font-bold text-stone-900">{{ $mode->label() }}</p>
                                <p class="text-xs text-stone-500">{{ $mode->description() }}</p>
                            </div>
                        </label>
                    @endforeach

                    <div class="pt-2">
                        <button type="submit" class="rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 cursor-pointer">
                            Simpan Mode Prediksi
                        </button>
                    </div>
                </form>
            </section>

            <section class="lg:col-span-7 rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] space-y-5">
                <div>
                    <h2 class="text-base font-bold text-stone-900">Hari Libur &amp; Event Khusus</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Tambahkan tanggal libur nasional, gajian, atau acara lokal agar prediksi naik otomatis.</p>
                </div>

                <form method="POST" action="{{ route('pengaturan.hari-khusus.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    @csrf
                    <input type="date" name="tanggal" value="{{ old('tanggal') }}" required class="sm:col-span-4 rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                    <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Nama hari libur / event" required class="sm:col-span-5 rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                    <select name="faktor_manual" class="sm:col-span-3 rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                        <option value="1.10">+10%</option>
                        <option value="1.15" selected>+15%</option>
                        <option value="1.25">+25%</option>
                        <option value="1.30">+30%</option>
                    </select>
                    <button type="submit" class="sm:col-span-12 rounded-full border border-[#156d42] text-[#145335] bg-emerald-50 hover:bg-emerald-100 py-2 text-xs font-bold transition cursor-pointer">
                        + Tambah Hari Libur / Event
                    </button>
                </form>

                <div class="divide-y divide-stone-100">
                    @forelse ($specialDays as $event)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold text-stone-900">{{ $event->nama }}</p>
                                <p class="text-xs text-stone-500">{{ $event->tanggal->translatedFormat('d M Y') }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-[#145335]">+{{ rtrim(rtrim(number_format((($event->faktor_manual - 1) * 100), 1, ',', '.'), '0'), ',') }}%</span>
                                <form method="POST" action="{{ route('pengaturan.hari-khusus.destroy', $event) }}" onsubmit="return confirm('Hapus hari khusus ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="py-3 text-sm text-stone-500">Belum ada hari khusus. Prediksi memakai faktor 1,00.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- TAB 3: PRODUK --}}
        <section x-show="tab === 'produk'" x-cloak class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-stone-900">Daftar Produk &amp; Konversi Ekor</h2>
                    <p class="text-xs text-stone-500">Atur harga jual dan berapa porsi per 1 ekor bebek agar stok terhitung akurat.</p>
                </div>

                <button
                    type="button"
                    @click="$dispatch('open-modal', 'product-modal')"
                    class="self-start rounded-full bg-emerald-hero px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 cursor-pointer"
                >+ Tambah Produk</button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-100 text-[11px] font-bold uppercase tracking-wider text-stone-400">
                            <th class="py-3 pr-4">Nama Produk</th>
                            <th class="py-3 px-3 text-right">Harga</th>
                            <th class="py-3 px-3">Satuan</th>
                            <th class="py-3 px-3 text-right">Porsi per Ekor</th>
                            <th class="py-3 px-3">Prediksi</th>
                            <th class="py-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-sm">
                        @forelse ($products as $product)
                            <tr class="hover:bg-stone-50/70">
                                <td class="py-3.5 pr-4 font-bold text-stone-900">{{ $product->nama }}</td>
                                <td class="py-3.5 px-3 text-right font-semibold text-stone-800 tabular-nums">Rp{{ number_format($product->harga, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3 text-stone-600">{{ $product->satuan }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums text-stone-700">{{ $product->porsi_per_ekor }} porsi</td>
                                <td class="py-3.5 px-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $product->is_forecasted ? 'bg-emerald-100 text-[#145335]' : 'bg-stone-100 text-stone-600' }}">
                                        {{ $product->is_forecasted ? 'Ikut' : 'Tidak' }}
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="$dispatch('open-modal', 'product-edit-{{ $product->id }}')"
                                            class="rounded-full border border-stone-200 px-3 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer"
                                        >Ubah</button>
                                        <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus produk {{ $product->nama }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full border border-red-200 px-3 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-sm text-stone-500">Belum ada produk. Tambahkan produk pertama.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Modal Tambah Produk --}}
            <x-modal name="product-modal" title="Tambah Produk" maxWidth="max-w-md">
                <form method="POST" action="{{ route('products.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Nama Produk</label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Harga (Rp)</label>
                            <input type="number" name="harga" min="1000" step="500" value="{{ old('harga', 35000) }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Satuan</label>
                            <select name="satuan" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                                <option value="porsi">porsi</option>
                                <option value="ekor">ekor</option>
                                <option value="paket">paket</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Porsi per 1 Ekor Bebek</label>
                        <input type="number" name="porsi_per_ekor" min="1" max="10" value="{{ old('porsi_per_ekor', 4) }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    </div>

                    <label class="flex items-center gap-2 text-sm text-stone-700">
                        <input type="checkbox" name="is_forecasted" value="1" checked class="rounded border-stone-300 text-[#156d42]">
                        Ikut dihitung dalam prediksi penjualan bebek
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="$dispatch('close-modal')" class="rounded-full border border-stone-200 px-4 py-2 text-sm font-semibold text-stone-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-full bg-emerald-hero px-5 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Produk</button>
                    </div>
                </form>
            </x-modal>

            {{-- Modal Ubah Produk --}}
            @foreach ($products as $product)
                <x-modal name="product-edit-{{ $product->id }}" title="Ubah Produk" maxWidth="max-w-md">
                    <form method="POST" action="{{ route('products.update', $product) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Nama Produk</label>
                            <input type="text" name="nama" value="{{ $product->nama }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Harga (Rp)</label>
                                <input type="number" name="harga" min="1000" step="500" value="{{ $product->harga }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Satuan</label>
                                <select name="satuan" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                                    @foreach (['porsi', 'ekor', 'paket'] as $satuan)
                                        <option value="{{ $satuan }}" @selected($product->satuan === $satuan)>{{ $satuan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Porsi per 1 Ekor Bebek</label>
                            <input type="number" name="porsi_per_ekor" min="1" max="10" value="{{ $product->porsi_per_ekor }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                        </div>

                        <label class="flex items-center gap-2 text-sm text-stone-700">
                            <input type="checkbox" name="is_forecasted" value="1" @checked($product->is_forecasted) class="rounded border-stone-300 text-[#156d42]">
                            Ikut dihitung dalam prediksi penjualan bebek
                        </label>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="$dispatch('close-modal')" class="rounded-full border border-stone-200 px-4 py-2 text-sm font-semibold text-stone-700 cursor-pointer">Batal</button>
                            <button type="submit" class="rounded-full bg-emerald-hero px-5 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Produk</button>
                        </div>
                    </form>
                </x-modal>
            @endforeach
        </section>
    </div>
</x-layouts.app>
