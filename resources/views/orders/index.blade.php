<x-layouts.app title="Daftar Order">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Order</h1>
                <p class="mt-0.5 text-sm text-stone-500">Catat pesanan kasir, dine-in, bawa pulang, online, dan pre-order.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ route('nota.index') }}"
                    class="inline-flex items-center gap-2 rounded-full border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50 transition"
                >Upload Nota OCR</a>

                <button
                    type="button"
                    @click="$dispatch('open-modal', 'quick-order')"
                    class="inline-flex items-center gap-2 rounded-full bg-emerald-hero px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer"
                >
                    <span class="text-base leading-none">+</span>
                    <span>Tambah Order</span>
                </button>
            </div>
        </div>

        {{-- Filter & Pencarian --}}
        <form
            method="GET"
            action="{{ route('orders.index') }}"
            class="rounded-3xl bg-white border border-stone-200/80 p-4 sm:p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]"
        >
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-5 relative">
                    <svg class="w-4 h-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input
                        type="search"
                        name="q"
                        value="{{ $filter['q'] ?? '' }}"
                        placeholder="Cari kode, menu, atau nama pelanggan..."
                        class="w-full rounded-2xl border border-stone-200 bg-stone-50 pl-10 pr-4 py-2.5 text-sm text-stone-800 focus:border-[#156d42] focus:bg-white focus:outline-none"
                    >
                </div>

                <div class="md:col-span-3">
                    <select
                        name="tanggal"
                        onchange="this.form.submit()"
                        aria-label="Filter tanggal"
                        class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-medium text-stone-700 focus:border-[#156d42] focus:bg-white focus:outline-none"
                    >
                        <option value="semua" @selected(($filter['tanggal'] ?? 'semua') === 'semua')>Semua Tanggal</option>
                        <option value="hari_ini" @selected(($filter['tanggal'] ?? '') === 'hari_ini')>Hari Ini</option>
                        <option value="kemarin" @selected(($filter['tanggal'] ?? '') === 'kemarin')>Kemarin</option>
                        <option value="minggu_ini" @selected(($filter['tanggal'] ?? '') === 'minggu_ini')>7 Hari Terakhir</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <select
                        name="tipe"
                        onchange="this.form.submit()"
                        aria-label="Filter tipe order"
                        class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-medium text-stone-700 focus:border-[#156d42] focus:bg-white focus:outline-none"
                    >
                        <option value="semua">Semua Tipe Order</option>
                        @foreach (\App\Enums\OrderType::cases() as $tipe)
                            <option value="{{ $tipe->value }}" @selected(($filter['tipe'] ?? '') === $tipe->value)>{{ $tipe->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-1 flex items-center justify-end">
                    <a
                        href="{{ route('orders.index') }}"
                        class="w-full md:w-auto rounded-2xl border border-stone-200 px-3.5 py-2.5 text-xs font-semibold text-stone-600 hover:bg-stone-100 transition text-center"
                    >Reset</a>
                </div>
            </div>
        </form>

        {{-- Tabel Order --}}
        <section class="rounded-3xl bg-white border border-stone-200/80 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-100 bg-stone-50/70 text-[11px] font-bold uppercase tracking-wider text-stone-400">
                            <th class="py-3.5 pl-6 pr-4">Kode</th>
                            <th class="py-3.5 pr-4">Tanggal &amp; Jam</th>
                            <th class="py-3.5 pr-4">Produk / Menu</th>
                            <th class="py-3.5 pr-4">Pelanggan</th>
                            <th class="py-3.5 pr-4">Tipe</th>
                            <th class="py-3.5 pr-4">Bayar</th>
                            <th class="py-3.5 pr-4 text-right">Total</th>
                            <th class="py-3.5 pr-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-sm">
                        @forelse ($orders as $order)
                            <tr class="hover:bg-stone-50/70 transition">
                                <td class="py-3.5 pl-6 pr-4 font-bold text-stone-900">
                                    {{ $order->kode }}
                                    @if ($order->sumber === \App\Enums\OrderSource::Ocr)
                                        <span class="mt-1 flex items-center gap-1.5">
                                            <span class="inline-flex rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-bold text-sky-900">OCR</span>
                                            @if ($order->upload)
                                                <a
                                                    href="{{ route('nota.berkas', $order->upload) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    title="Buka foto nota asli: {{ $order->upload->original_name }}"
                                                    class="text-[11px] font-semibold text-[#156d42] hover:underline"
                                                >Lihat nota asli</a>
                                            @endif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 pr-4 text-stone-500 text-xs">
                                    {{ $order->tanggal->translatedFormat('d M Y') }}
                                    <span class="text-stone-400">· {{ $order->created_at?->format('H:i') }}</span>
                                    @if ($order->is_preorder)
                                        <span class="block text-amber-700">Ambil {{ $order->tanggal_pengambilan?->translatedFormat('d M Y') }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 pr-4 font-medium text-stone-800">
                                    {{ $order->items_ringkas }}
                                    @if ($order->is_preorder)
                                        <span class="ml-1.5 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Pre-order</span>
                                    @endif
                                </td>
                                <td class="py-3.5 pr-4 text-stone-600">{{ $order->pelanggan ?: 'Pelanggan Umum' }}</td>
                                <td class="py-3.5 pr-4">
                                    <span class="inline-flex rounded-full bg-emerald-50 text-[#145335] px-2.5 py-0.5 text-xs font-semibold">{{ $order->tipe->label() }}</span>
                                </td>
                                <td class="py-3.5 pr-4 text-stone-600">{{ $order->metode_bayar }}</td>
                                <td class="py-3.5 pr-4 text-right font-bold text-stone-900 tabular-nums">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                                <td class="py-3.5 pr-6 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="$dispatch('open-modal', 'edit-order-{{ $order->id }}')"
                                            class="rounded-full border border-stone-200 px-3 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-100 transition cursor-pointer"
                                        >Edit</button>
                                        <form method="POST" action="{{ route('orders.destroy', $order) }}" onsubmit="return confirm('Hapus order {{ $order->kode }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full border border-red-200 px-3 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 transition cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 text-center text-sm text-stone-500">
                                    Belum ada order yang cocok dengan pencarian atau filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    <tfoot class="border-t-2 border-stone-200 bg-emerald-50/50">
                        <tr>
                            <td colspan="6" class="py-4 pl-6 pr-4 text-sm font-bold text-stone-800">
                                Total ({{ $orders->count() }} order ditampilkan)
                            </td>
                            <td class="py-4 pr-4 text-right text-base font-extrabold text-[#145335] tabular-nums">Rp{{ number_format($total, 0, ',', '.') }}</td>
                            <td class="py-4 pr-6"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- Modal Edit Order per baris --}}
        @foreach ($orders as $order)
            <x-modal name="edit-order-{{ $order->id }}" title="Edit Order {{ $order->kode }}" maxWidth="max-w-lg">
                <form
                    method="POST"
                    action="{{ route('orders.update', $order) }}"
                    x-data="orderItemsForm(
                        @js($products->map(fn ($product) => ['id' => $product->id, 'nama' => $product->nama, 'harga' => $product->harga])->values()),
                        @js($order->items->map(fn ($item) => ['product_id' => $item->product_id, 'qty' => $item->qty])->values()),
                        @js($order->is_preorder)
                    )"
                    class="space-y-4"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Tanggal Order</label>
                        <input type="date" name="tanggal" value="{{ $order->tanggal->toDateString() }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500">Menu / Item</label>
                            <button type="button" @click="addItem()" class="text-xs font-semibold text-[#156d42] hover:underline cursor-pointer">+ Tambah Item</button>
                        </div>
                        <div class="space-y-2">
                            <template x-for="(item, index) in items" :key="item.key">
                                <div class="grid grid-cols-12 gap-2 items-center">
                                    <select :name="`items[${index}][product_id]`" x-model="item.product_id" class="col-span-8 rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                                        <template x-for="product in products" :key="product.id">
                                            <option :value="product.id" x-text="product.nama"></option>
                                        </template>
                                    </select>
                                    <input type="number" min="1" :name="`items[${index}][qty]`" x-model.number="item.qty" class="col-span-3 rounded-xl border border-stone-200 bg-stone-50 px-2 py-2 text-sm font-bold">
                                    <button type="button" @click="removeItem(index)" class="col-span-1 text-xs font-semibold text-red-600 cursor-pointer" aria-label="Hapus item">×</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Tipe</label>
                            <select name="tipe" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                                @foreach (\App\Enums\OrderType::cases() as $tipe)
                                    <option value="{{ $tipe->value }}" @selected($order->tipe === $tipe)>{{ $tipe->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Metode Bayar</label>
                            <select name="metode_bayar" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                                @foreach (['Tunai', 'QRIS', 'Transfer', 'Aplikasi Online'] as $bayar)
                                    <option value="{{ $bayar }}" @selected($order->metode_bayar === $bayar)>{{ $bayar }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Pelanggan</label>
                        <input type="text" name="pelanggan" value="{{ $order->pelanggan }}" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4 space-y-3">
                        <label class="flex items-center justify-between gap-3 cursor-pointer">
                            <span class="text-sm font-semibold text-stone-900">Pre-order</span>
                            <span class="relative inline-flex items-center">
                                <input type="checkbox" name="is_preorder" value="1" x-model="preorder" class="sr-only peer">
                                <span class="w-11 h-6 rounded-full bg-stone-300 peer-checked:bg-[#156d42] transition relative">
                                    <span class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition" :class="preorder ? 'translate-x-5' : ''"></span>
                                </span>
                            </span>
                        </label>
                        <div x-show="preorder" x-cloak>
                            <label class="block text-xs font-semibold text-stone-600 mb-1.5">Tanggal Pengambilan</label>
                            <input type="date" name="tanggal_pengambilan" value="{{ $order->tanggal_pengambilan?->toDateString() }}" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200/80 px-4 py-3 flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-900">Total (dihitung server)</span>
                        <span class="text-lg font-extrabold text-[#145335] tabular-nums" x-text="rupiah(total)"></span>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="$dispatch('close-modal')" class="rounded-full border border-stone-200 px-4 py-2 text-sm font-semibold text-stone-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-full bg-emerald-hero px-5 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    </div>
</x-layouts.app>
