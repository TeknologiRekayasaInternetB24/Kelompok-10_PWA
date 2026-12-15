<?php

namespace App\Http\Controllers;

use App\Http\Requests\MenuRequest;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        return view('menu.index', [
            'menus' => Menu::query()->orderBy('urutan')->orderBy('id')->get(),
            'nextUrutan' => (int) Menu::query()->max('urutan') + 1,
        ]);
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['gambar']);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('menus', 'public');
        }

        $menu = Menu::query()->create($data);

        return redirect()
            ->route('menus.index')
            ->with('sukses', 'Menu "'.$menu->nama.'" berhasil ditambahkan dan ditampilkan di landing page.');
    }

    public function update(MenuRequest $request, Menu $menu): RedirectResponse
    {
        $data = $request->validated();
        unset($data['gambar']);

        if ($request->hasFile('gambar')) {
            if ($menu->isGambarUnggahan()) {
                Storage::disk('public')->delete($menu->gambar);
            }

            $data['gambar'] = $request->file('gambar')->store('menus', 'public');
        }

        $menu->update($data);

        return redirect()
            ->route('menus.index')
            ->with('sukses', 'Menu "'.$menu->nama.'" berhasil diperbarui.');
    }

    public function toggleActive(Menu $menu): RedirectResponse
    {
        $menu->update(['is_active' => ! $menu->is_active]);

        $pesan = $menu->is_active
            ? 'Menu "'.$menu->nama.'" kembali ditampilkan di landing page.'
            : 'Menu "'.$menu->nama.'" disembunyikan dari landing page.';

        return redirect()->route('menus.index')->with('sukses', $pesan);
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->isGambarUnggahan()) {
            Storage::disk('public')->delete($menu->gambar);
        }

        $menu->delete();

        return redirect()
            ->route('menus.index')
            ->with('sukses', 'Menu "'.$menu->nama.'" berhasil dihapus.');
    }
}
