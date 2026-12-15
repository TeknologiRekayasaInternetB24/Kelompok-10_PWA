<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $filter = [
            'q' => $request->string('q')->toString(),
            'tanggal' => $request->string('tanggal')->toString(),
            'tipe' => $request->string('tipe')->toString(),
        ];

        $orders = $this->orderService->daftar($filter);

        return view('orders.index', [
            'orders' => $orders,
            'products' => Product::query()->orderBy('nama')->get(),
            'total' => (int) $orders->sum('total'),
            'filter' => $filter,
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        try {
            $this->orderService->buat($request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['items' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('orders.index')->with('sukses', 'Order berhasil ditambahkan.');
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->ubah($order, $request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['items' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('orders.index')->with('sukses', 'Order berhasil diperbarui.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $this->orderService->hapus($order);

        return redirect()->route('orders.index')->with('sukses', 'Order berhasil dihapus.');
    }
}
