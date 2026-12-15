<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\ForecastService;
use App\Services\LocationResolver;
use App\Services\WeatherImpactService;
use App\Services\WeatherService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        DashboardService $dashboardService,
        ForecastService $forecastService,
        WeatherService $weatherService,
        WeatherImpactService $weatherImpactService,
        LocationResolver $locationResolver,
    ): View {
        $ringkasan = $dashboardService->ringkasan();
        $besok = today()->addDay();

        $prediksi = $forecastService->untukTanggal($besok);
        $cuaca = $weatherService->untukTanggal($besok);
        $lokasi = $locationResolver->resolve();

        return view('dashboard', [
            'weeklyBars' => $ringkasan['grafik_omzet'],
            'recentOrders' => $ringkasan['recent_orders'],
            'upcomingPreorders' => $ringkasan['upcoming_preorders'],
            'ringkasan' => $ringkasan,
            'prediksi' => $prediksi,
            'cuaca' => $cuaca,
            'dampakCuaca' => $weatherImpactService->nilai($cuaca),
            'lokasi' => $lokasi,
            'sumberLokasi' => match ($lokasi['sumber'] ?? null) {
                'gps_browser' => 'GPS terkini',
                'lokasi_warung' => 'lokasi tersimpan',
                default => 'bawaan',
            },
        ]);
    }
}
