<?php

namespace App\Http\Controllers;

use App\Enums\RiskMode;
use App\Http\Requests\ForecastFinalRequest;
use App\Http\Requests\RiskModeRequest;
use App\Models\Forecast;
use App\Models\Setting;
use App\Services\ForecastService;
use App\Services\LocationResolver;
use App\Services\WeatherImpactService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PredictionController extends Controller
{
    public function __construct(
        private readonly ForecastService $forecastService,
        private readonly WeatherService $weatherService,
        private readonly WeatherImpactService $weatherImpactService,
        private readonly LocationResolver $locationResolver,
    ) {}

    public function index(): View
    {
        $target = today()->addDay();
        $forecast = $this->forecastService->untukTanggal($target);

        $cuaca = $this->weatherService->untukTanggal($target);
        $dampakCuaca = $this->weatherImpactService->nilai($cuaca);

        $riwayat = Forecast::query()
            ->whereNotNull('aktual_terjual')
            ->orderByDesc('tanggal_target')
            ->limit(7)
            ->get()
            ->sortBy('tanggal_target')
            ->values();

        $riwayatRows = $riwayat->map(function (Forecast $item): array {
            $prediksi = $item->prediksi_final;
            $aktual = (int) $item->aktual_terjual;
            $selisih = $aktual - $prediksi;

            return [
                'tanggal' => $item->tanggal_target->translatedFormat('l, d M'),
                'prediksi' => $prediksi,
                'aktual' => $aktual,
                'selisih' => ($selisih > 0 ? '+' : '').$selisih.' ekor',
                'akurasi' => $aktual > 0
                    ? number_format(max(0, 100 - (abs($selisih) / $aktual * 100)), 1, ',', '.').'%'
                    : '—',
                'status' => abs($selisih) <= 1 ? 'Sangat Tepat' : (abs($selisih) <= 3 ? 'Tepat' : 'Perlu evaluasi'),
            ];
        });

        return view('prediksi.index', [
            'forecast' => $forecast,
            'cuaca' => $cuaca,
            'dampakCuaca' => $dampakCuaca,
            'lokasi' => $this->locationResolver->resolve(),
            'riwayat' => $riwayatRows,
            'chartData' => [
                'labels' => $riwayat->map(fn (Forecast $item): string => $item->tanggal_target->isoFormat('ddd'))->all(),
                'predicted' => $riwayat->map(fn (Forecast $item): int => $item->prediksi_final)->all(),
                'actual' => $riwayat->map(fn (Forecast $item): int => (int) $item->aktual_terjual)->all(),
            ],
            'riskModes' => RiskMode::cases(),
            'modeSekarang' => $forecast->mode,
        ]);
    }

    public function updateMode(RiskModeRequest $request): RedirectResponse
    {
        $mode = RiskMode::from($request->validated('mode_risiko'));

        $setting = Setting::query()->firstOrCreate([], [
            'nama_usaha' => config('catat_bebek.usaha.nama'),
            'jam_buka' => config('catat_bebek.usaha.jam_buka'),
            'jam_tutup' => config('catat_bebek.usaha.jam_tutup'),
            'mode_risiko' => RiskMode::Seimbang,
        ]);

        $setting->update(['mode_risiko' => $mode]);

        $this->forecastService->buat(today()->addDay(), $mode);

        return redirect()->route('prediksi.index')->with('sukses', 'Mode risiko diperbarui. Prediksi besok dihitung ulang.');
    }

    public function updateFinal(ForecastFinalRequest $request, Forecast $forecast): RedirectResponse
    {
        $forecast->update([
            'jumlah_final_dimasak' => $request->validated('jumlah_final_dimasak'),
        ]);

        return back()->with('sukses', 'Jumlah bebek yang dimasak berhasil disimpan.');
    }
}
