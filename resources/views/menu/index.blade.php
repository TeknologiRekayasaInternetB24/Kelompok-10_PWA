<x-layouts.app title="Menu Landing Page">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Menu Landing Page</h1>
                <p class="mt-0.5 text-sm text-stone-500">Kelola sajian yang tampil di bagian Menu pada landing page. Menu aktif langsung terlihat oleh pengunjung.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('landing') }}#menu"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50 transition"
                >
                    <x-sidebar-icon name="globe" />
                    Lihat Landing Page
                </a>
                <button
                    type="button"
                    @click="$dispatch('open-modal', 'menu-modal')"
                    class="inline-flex items-center gap-2 rounded-full bg-emerald-hero px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:opacity-95 transition cursor-pointer"
                >
                    + Tambah Menu
                </button>
            </div>
        </div>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-3xl bg-white border border-stone-200/80 p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Total Menu</p>
                <p class="mt-1 text-2xl font-extrabold tracking-tight text-stone-900">{{ $menus->count() }}</p>
            </div>
            <div class="rounded-3xl bg-white border border-stone-200/80 p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Tampil di Landing</p>
                <p class="mt-1 text-2xl font-extrabold tracking-tight text-[#156d42]">{{ $menus->where('is_active', true)->count() }}</p>
            </div>
            <div class="rounded-3xl bg-white border border-stone-200/80 p-5 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Disembunyikan</p>
                <p class="mt-1 text-2xl font-extrabold tracking-tight text-stone-500">{{ $menus->where('is_active', false)->count() }}</p>
            </div>
        </div>

        {{-- Tabel Menu --}}
        <section class="rounded-3xl bg-white border border-stone-200/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left">
                    <thead>
                        <tr class="border-b border-stone-100 text-[11px] font-bold uppercase tracking-wider text-stone-400">
                            <th class="pb-3 pr-4">Menu</th>
                            <th class="pb-3 px-3 text-right">Harga</th>
                            <th class="pb-3 px-3 text-center">Urutan</th>
                            <th class="pb-3 px-3">Status</th>
                            <th class="pb-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-sm">
                        @forelse ($menus as $menu)
                            <tr class="hover:bg-stone-50/70">
                                <td class="py-3.5 pr-4">
                                    <div class="flex items-center gap-3">
                                        @if ($menu->gambarUrl())
                                            <img
                                                src="{{ $menu->gambarUrl() }}"
                                                alt="Foto {{ $menu->nama }}"
                                                class="w-14 h-14 rounded-full object-cover border border-stone-200 shrink-0"
                                                loading="lazy"
                                            >
                                        @else
                                            <span class="w-14 h-14 rounded-full bg-stone-100 border border-stone-200 text-stone-400 flex items-center justify-center shrink-0">
                                                <x-sidebar-icon name="utensils" />
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-bold text-stone-900">{{ $menu->nama }}</p>
                                            @if ($menu->tag)
                                                <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#145335]">
                                                    {{ $menu->tag }}
                                                </span>
                                            @else
                                                <span class="text-xs text-stone-400">Tanpa label</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 text-right font-semibold text-stone-800 tabular-nums whitespace-nowrap">
                                    Rp{{ number_format($menu->harga, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3 text-center tabular-nums text-stone-600">
                                    {{ $menu->urutan }}
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="flex flex-col items-start gap-1.5">
                                        <span @class([
                                            'inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                            'bg-emerald-100 text-[#145335]' => $menu->is_active,
                                            'bg-stone-100 text-stone-600' => ! $menu->is_active,
                                        ])>
                                            {{ $menu->is_active ? 'Tampil' : 'Disembunyikan' }}
                                        </span>
                                        <form method="POST" action="{{ route('menus.status', $menu) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-[11px] font-semibold text-stone-500 underline underline-offset-2 hover:text-[#145335] cursor-pointer">
                                                {{ $menu->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                                <td class="py-3.5 pl-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="$dispatch('open-modal', 'menu-edit-{{ $menu->id }}')"
                                            class="rounded-full border border-stone-200 px-3 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer"
                                        >Ubah</button>
                                        <form method="POST" action="{{ route('menus.destroy', $menu) }}" onsubmit="return confirm('Hapus menu {{ addslashes($menu->nama) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full border border-red-200 px-3 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center">
                                    <p class="text-sm font-semibold text-stone-700">Belum ada menu untuk landing page.</p>
                                    <p class="mt-1 text-xs text-stone-500">Klik "+ Tambah Menu" untuk membuat sajian pertama.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Modal Tambah Menu --}}
        <x-modal name="menu-modal" title="Tambah Menu" maxWidth="max-w-lg">
            <form method="POST" action="{{ route('menus.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="menu-nama" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Nama Menu</label>
                    <input id="menu-nama" type="text" name="nama" value="{{ old('nama') }}" placeholder="Contoh: Bebek Bumbu Hitam" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label for="menu-harga" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Harga (Rp)</label>
                        <input id="menu-harga" type="number" name="harga" min="1000" step="500" value="{{ old('harga', 35000) }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="menu-urutan" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Urutan</label>
                        <input id="menu-urutan" type="number" name="urutan" min="1" max="999" value="{{ old('urutan', $nextUrutan) }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label for="menu-tag" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Label Badge <span class="normal-case tracking-normal font-normal text-stone-400">(opsional)</span></label>
                    <input id="menu-tag" type="text" name="tag" value="{{ old('tag') }}" maxlength="50" placeholder="Contoh: Paling dicari / Pedas segar" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label for="menu-gambar" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Foto Menu <span class="normal-case tracking-normal font-normal text-stone-400">(opsional)</span></label>
                    <input id="menu-gambar" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#145335]">
                    <p class="mt-1.5 text-[11px] text-stone-500">Format JPG, PNG, atau WebP, maksimal 2 MB. Disarankan foto persegi. Jika kosong, landing page memakai ikon bawaan.</p>
                </div>

                <label class="flex items-center gap-2 text-sm text-stone-700">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-stone-300 text-[#156d42]">
                    Tampilkan di landing page
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="$dispatch('close-modal')" class="rounded-full border border-stone-200 px-4 py-2 text-sm font-semibold text-stone-700 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-full bg-emerald-hero px-5 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Menu</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Ubah Menu --}}
        @foreach ($menus as $menu)
            <x-modal name="menu-edit-{{ $menu->id }}" title="Ubah Menu" maxWidth="max-w-lg">
                <form method="POST" action="{{ route('menus.update', $menu) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-3 rounded-2xl bg-stone-50 border border-stone-200 p-3">
                        @if ($menu->gambarUrl())
                            <img src="{{ $menu->gambarUrl() }}" alt="Foto {{ $menu->nama }}" class="w-14 h-14 rounded-full object-cover border border-stone-200 shrink-0">
                        @else
                            <span class="w-14 h-14 rounded-full bg-white border border-stone-200 text-stone-400 flex items-center justify-center shrink-0">
                                <x-sidebar-icon name="utensils" />
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-stone-900 truncate">{{ $menu->nama }}</p>
                            <p class="text-xs text-stone-500">Rp{{ number_format($menu->harga, 0, ',', '.') }} · Urutan {{ $menu->urutan }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="menu-edit-nama-{{ $menu->id }}" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Nama Menu</label>
                        <input id="menu-edit-nama-{{ $menu->id }}" type="text" name="nama" value="{{ $menu->nama }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label for="menu-edit-harga-{{ $menu->id }}" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Harga (Rp)</label>
                            <input id="menu-edit-harga-{{ $menu->id }}" type="number" name="harga" min="1000" step="500" value="{{ $menu->harga }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="menu-edit-urutan-{{ $menu->id }}" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Urutan</label>
                            <input id="menu-edit-urutan-{{ $menu->id }}" type="number" name="urutan" min="1" max="999" value="{{ $menu->urutan }}" required class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="menu-edit-tag-{{ $menu->id }}" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Label Badge <span class="normal-case tracking-normal font-normal text-stone-400">(opsional)</span></label>
                        <input id="menu-edit-tag-{{ $menu->id }}" type="text" name="tag" value="{{ $menu->tag }}" maxlength="50" placeholder="Contoh: Paling dicari / Pedas segar" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label for="menu-edit-gambar-{{ $menu->id }}" class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Ganti Foto Menu <span class="normal-case tracking-normal font-normal text-stone-400">(opsional)</span></label>
                        <input id="menu-edit-gambar-{{ $menu->id }}" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-2xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#145335]">
                        <p class="mt-1.5 text-[11px] text-stone-500">Biarkan kosong jika tidak ingin mengganti foto. Format JPG, PNG, atau WebP, maksimal 2 MB.</p>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-stone-700">
                        <input type="checkbox" name="is_active" value="1" @checked($menu->is_active) class="rounded border-stone-300 text-[#156d42]">
                        Tampilkan di landing page
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="$dispatch('close-modal')" class="rounded-full border border-stone-200 px-4 py-2 text-sm font-semibold text-stone-700 cursor-pointer">Batal</button>
                        <button type="submit" class="rounded-full bg-emerald-hero px-5 py-2 text-sm font-semibold text-white cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    </div>
</x-layouts.app>
