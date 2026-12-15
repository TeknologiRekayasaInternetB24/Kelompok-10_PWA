<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Services\ForecastService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class LocationController extends Controller
{
    /**
     * Simpan koordinat GPS yang dikirim browser setelah admin menekan tombol,
     * lalu langsung ambil cuaca dan hitung ulang prediksi besok.
     */
    public function update(
        LocationRequest $request,
        WeatherService $weatherService,
        ForecastService $forecastService,
    ): RedirectResponse {
        $user = $request->user();

        $user->update([
            'latitude' => round((float) $request->validated('latitude'), 6),
            'longitude' => round((float) $request->validated('longitude'), 6),
            'location_name' => $request->validated('location_name') ?: 'Lokasi GPS',
            'location_updated_at' => now(),
        ]);

        $cuaca = null;

        try {
            $cuaca = $weatherService->perbarui($user);

            if ($cuaca !== null) {
                $forecastService->buat(today()->addDay());
            }
        } catch (Throwable $exception) {
            Log::error('Gagal memperbarui cuaca setelah lokasi disimpan.', [
                'user_id' => $user->getKey(),
                'pesan' => $exception->getMessage(),
            ]);
        }

        return back()->with(
            'sukses',
            $cuaca !== null
                ? 'Lokasi dan prakiraan cuaca berhasil diperbarui.'
                : 'Lokasi berhasil diperbarui. Prakiraan cuaca belum tersedia; periksa koneksi internet.',
        );
    }
}
