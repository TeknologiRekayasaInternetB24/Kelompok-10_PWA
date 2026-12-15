<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class ProductController extends Controller
{
    public function store(ProductRequest $request): RedirectResponse
    {
        Product::query()->create($request->validated());

        return redirect()->route('pengaturan.index')->with('sukses', 'Produk berhasil ditambahkan.');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()->route('pengaturan.index')->with('sukses', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return redirect()
                ->route('pengaturan.index')
                ->with('gagal', 'Produk "'.$product->nama.'" sudah dipakai di order sehingga tidak bisa dihapus.');
        }

        $product->delete();

        return redirect()->route('pengaturan.index')->with('sukses', 'Produk berhasil dihapus.');
    }
}
