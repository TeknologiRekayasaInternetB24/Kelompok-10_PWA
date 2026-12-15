<x-modal name="quick-order" title="Tambah Order Baru" maxWidth="max-w-xl">
    <form
        method="POST"
        action="{{ route('orders.store') }}"
        x-data="orderItemsForm(@js($produkOrder ?? []), [{ product_id: {{ $produkOrder[0]->id ?? 'null' }}, qty: 1 }], false)"
        class="space-y-5"
    >
        @csrf

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-2">Tanggal Order</label>
            <input
                type="date"
                name="tanggal"
                value="{{ old('tanggal', now()->toDateString()) }}"
                required
                class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-medium text-stone-800 focus:border-[#156d42] focus:bg-white focus:outline-none"
            >
        </div>

        {{-- Daftar Item --}}
        <div>
            <div class="flex items-center justify-between mb-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500">Produk</label>
                <button
                    type="button"
                    @click="addItem()"
                    class="rounded-full border border-stone-200 px-3 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer"
                >+ Tambah Item</button>
            </div>

            <div class="space-y-2">
                <template x-for="(item, index) in items" :key="item.key">
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <select
                            :name="`items[${index}][product_id]`"
                            x-model="item.product_id"
                            class="col-span-8 rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm font-medium text-stone-800 focus:border-[#156d42] focus:bg-white focus:outline-none"
                        >
                            <template x-for="product in products" :key="product.id">
                                <option :value="product.id" x-text="product.nama"></option>
                            </template>
                        </select>
                        <input
                            type="number"
                            min="1"
                            max="999"
                            :name="`items[${index}][qty]`"
                            x-model.number="item.qty"
                            class="col-span-3 rounded-2xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm font-bold text-stone-800 tabular-nums focus:border-[#156d42] focus:bg-white focus:outline-none"
                        >
                        <button
                            type="button"
                            @click="removeItem(index)"
                            class="col-span-1 text-xs font-semibold text-red-600 hover:underline cursor-pointer"
                            aria-label="Hapus item"
                        >×</button>
                    </div>
                </template>
            </div>
        </div>

        {{-- Tipe & Bayar --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="qo-type" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-2">Tipe Order</label>
                <select
                    id="qo-type"
                    name="tipe"
                    class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-medium text-stone-800 focus:border-[#156d42] focus:bg-white focus:outline-none"
                >
                    @foreach (\App\Enums\OrderType::cases() as $tipe)
                        <option value="{{ $tipe->value }}" @selected(old('tipe') === $tipe->value)>{{ $tipe->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="qo-payment" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-2">Metode Bayar</label>
                <select
                    id="qo-payment"
                    name="metode_bayar"
                    class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-medium text-stone-800 focus:border-[#156d42] focus:bg-white focus:outline-none"
                >
                    <option value="Tunai">Tunai</option>
                    <option value="QRIS">QRIS</option>
                    <option value="Transfer">Transfer Bank</option>
                    <option value="Aplikasi Online">Saldo Aplikasi Online</option>
                </select>
            </div>
        </div>

        <div>
            <label for="qo-customer" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-2">
                Nama Pelanggan <span class="font-normal text-stone-400">(opsional)</span>
            </label>
            <input
                id="qo-customer"
                type="text"
                name="pelanggan"
                value="{{ old('pelanggan') }}"
                placeholder="Contoh: Ibu Sari / Meja 4"
                class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm text-stone-800 placeholder:text-stone-400 focus:border-[#156d42] focus:bg-white focus:outline-none"
            >
        </div>

        {{-- Pre-order --}}
        <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-stone-900">Tandai sebagai Pre-order</p>
                    <p class="text-xs text-stone-500">Order dihitung pada tanggal pengambilan.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="is_preorder" value="1" x-model="preorder" class="sr-only peer">
                    <span class="w-11 h-6 rounded-full bg-stone-300 peer-checked:bg-[#156d42] transition relative">
                        <span class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition" :class="preorder ? 'translate-x-5' : ''"></span>
                    </span>
                </label>
            </div>

            <div x-show="preorder" x-cloak>
                <label for="qo-pickup" class="block text-xs font-semibold text-stone-600 mb-1.5">Tanggal Pengambilan</label>
                <input
                    id="qo-pickup"
                    type="date"
                    name="tanggal_pengambilan"
                    value="{{ old('tanggal_pengambilan') }}"
                    class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 focus:border-[#156d42] focus:outline-none"
                >
            </div>
        </div>

        {{-- Ringkasan Total --}}
        <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200/80 px-4 py-3.5 flex items-center justify-between">
            <div>
                <p class="text-xs text-emerald-800 font-medium">Ringkasan Total</p>
                <p class="text-xs text-emerald-700/80">Total dihitung dari harga produk di server.</p>
            </div>
            <p class="text-xl font-extrabold text-[#145335] tabular-nums" x-text="rupiah(total)"></p>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-1">
            <button
                type="button"
                @click="$dispatch('close-modal')"
                class="rounded-full border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50 transition cursor-pointer"
            >Batal</button>
            <button
                type="submit"
                class="rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer"
            >Simpan Order</button>
        </div>
    </form>
</x-modal>
