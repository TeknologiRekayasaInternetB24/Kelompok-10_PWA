<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockRequest;
use App\Models\StockDaily;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(): View
    {
        $hariIni = StockDaily::query()->whereDate('tanggal', today())->first();

        $riwayat = StockDaily::query()
            ->orderByDesc('tanggal')
            ->limit(30)
            ->get();

        return view('stok.index', [
            'riwayat' => $riwayat,
            'stokHariIni' => $hariIni,
            'stokTerakhir' => $hariIni ?? $riwayat->first(),
        ]);
    }

    public function store(StockRequest $request, StockService $stockService): RedirectResponse
    {
        $data = $request->validated();
        $tanggal = Carbon::parse($data['tanggal'])->toDateString();

        $stock = StockDaily::query()->whereDate('tanggal', $tanggal)->first()
            ?? new StockDaily(['tanggal' => $tanggal]);

        $stock->fill([
            'stok_awal' => $data['stok_awal'],
            'terbuang' => $data['terbuang'],
            'alasan_terbuang' => $data['terbuang'] > 0 ? ($data['alasan_terbuang'] ?? 'Tidak disebutkan') : null,
        ])->save();

        $stockService->hitungUlang($stock->tanggal);

        return redirect()->route('stok.index')->with('sukses', 'Catatan stok berhasil disimpan.');
    }
}
