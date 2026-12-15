<?php

namespace App\Http\Controllers;

use App\Enums\RiskMode;
use App\Http\Requests\BusinessSettingRequest;
use App\Http\Requests\RiskModeRequest;
use App\Http\Requests\SpecialDayRequest;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SpecialDay;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('pengaturan.index', [
            'setting' => Setting::query()->first(),
            'products' => Product::query()->orderBy('nama')->get(),
            'specialDays' => SpecialDay::query()->orderBy('tanggal')->get(),
            'riskModes' => RiskMode::cases(),
        ]);
    }

    public function updateBusiness(BusinessSettingRequest $request): RedirectResponse
    {
        $setting = Setting::query()->firstOrCreate([], [
            'nama_usaha' => config('catat_bebek.usaha.nama'),
            'jam_buka' => config('catat_bebek.usaha.jam_buka'),
            'jam_tutup' => config('catat_bebek.usaha.jam_tutup'),
            'mode_risiko' => RiskMode::Seimbang,
        ]);

        $setting->update($request->validated());

        return redirect()->route('pengaturan.index')->with('sukses', 'Profil usaha berhasil disimpan.');
    }

    public function updateRiskMode(RiskModeRequest $request): RedirectResponse
    {
        $setting = Setting::query()->firstOrCreate([], [
            'nama_usaha' => config('catat_bebek.usaha.nama'),
            'jam_buka' => config('catat_bebek.usaha.jam_buka'),
            'jam_tutup' => config('catat_bebek.usaha.jam_tutup'),
            'mode_risiko' => RiskMode::Seimbang,
        ]);

        $setting->update(['mode_risiko' => $request->validated('mode_risiko')]);

        return redirect()->route('pengaturan.index')->with('sukses', 'Mode risiko berhasil disimpan.');
    }

    public function storeSpecialDay(SpecialDayRequest $request): RedirectResponse
    {
        $tanggal = $request->validated('tanggal');
        $nama = $request->validated('nama');

        $specialDay = SpecialDay::query()
            ->whereDate('tanggal', $tanggal)
            ->where('nama', $nama)
            ->first()
            ?? new SpecialDay(['tanggal' => $tanggal, 'nama' => $nama]);

        $specialDay->faktor_manual = $request->validated('faktor_manual');
        $specialDay->save();

        return redirect()->route('pengaturan.index')->with('sukses', 'Hari khusus berhasil disimpan.');
    }

    public function destroySpecialDay(SpecialDay $specialDay): RedirectResponse
    {
        $specialDay->delete();

        return redirect()->route('pengaturan.index')->with('sukses', 'Hari khusus berhasil dihapus.');
    }
}
