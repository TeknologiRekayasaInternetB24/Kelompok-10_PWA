<?php

namespace App\Services;

use App\Enums\WeatherSource;
use App\Models\User;
use App\Models\WeatherDaily;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WeatherService
{
    /**
     * Cache prakiraan beberapa jam agar API tidak dipanggil berulang.
     */
    public const CACHE_HOURS = 3;

    public function __construct(private readonly LocationResolver $locationResolver) {}

    /**
     * Ambil prakiraan 3 hari dari Open-Meteo lalu simpan ke weather_daily.
     *
     * Kegagalan jaringan/API tidak boleh menghentikan aplikasi: error dicatat
     * ke log dan metode mengembalikan null agar prediksi tetap bisa dihitung.
     *
     * @return Collection<int, WeatherDaily>|null
     */
    public function perbarui(?User $user = null): ?Collection
    {
        $lokasi = $this->locationResolver->resolve($user);

        if ($lokasi === null) {
            Log::info('Prakiraan cuaca dilewati: lokasi belum tersedia.');

            return null;
        }

        $latitude = round((float) $lokasi['latitude'], 2);
        $longitude = round((float) $lokasi['longitude'], 2);
        $cacheKey = sprintf('cuaca:%s:%s:%s', today()->toDateString(), $latitude, $longitude);

        $data = Cache::get($cacheKey);

        if (! is_array($data)) {
            $data = $this->ambilDariApi($latitude, $longitude);

            if (is_array($data)) {
                $ttl = max(1, (int) config('catat_bebek.cache.weather', self::CACHE_HOURS * 3600));

                Cache::put($cacheKey, $data, now()->addSeconds($ttl));
            }
        }

        if (! is_array($data) || ! is_array($data['daily']['time'] ?? null)) {
            return null;
        }

        $harian = $data['daily'];
        $hasil = collect();

        foreach ($harian['time'] as $index => $tanggal) {
            $weather = WeatherDaily::query()
                ->whereDate('tanggal', $tanggal)
                ->where('latitude', $latitude)
                ->where('longitude', $longitude)
                ->first()
                ?? new WeatherDaily([
                    'tanggal' => $tanggal,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ]);

            $weather->fill([
                'prob_hujan' => isset($harian['precipitation_probability_max'][$index])
                    ? (int) $harian['precipitation_probability_max'][$index]
                    : null,
                'curah_hujan' => isset($harian['precipitation_sum'][$index])
                    ? (float) $harian['precipitation_sum'][$index]
                    : null,
                'suhu_max' => isset($harian['temperature_2m_max'][$index])
                    ? (float) $harian['temperature_2m_max'][$index]
                    : null,
                'weather_code' => isset($harian['weather_code'][$index])
                    ? (int) $harian['weather_code'][$index]
                    : null,
                'sumber' => WeatherSource::Forecast,
            ])->save();

            $hasil->push($weather);
        }

        return $hasil;
    }

    /**
     * Prakiraan tersimpan untuk tanggal dan lokasi yang sedang dipakai.
     */
    public function untukTanggal(CarbonInterface|string $tanggal, ?User $user = null): ?WeatherDaily
    {
        $lokasi = $this->locationResolver->resolve($user);

        $query = WeatherDaily::query()->untukTanggal($tanggal);

        if ($lokasi !== null) {
            $query->untukLokasi((float) $lokasi['latitude'], (float) $lokasi['longitude']);
        }

        return $query->orderByDesc('updated_at')->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function ambilDariApi(float $latitude, float $longitude): ?array
    {
        try {
            $response = Http::timeout(10)
                ->retry(2, 300)
                ->acceptJson()
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'daily' => 'precipitation_probability_max,precipitation_sum,temperature_2m_max,weather_code',
                    'timezone' => 'Asia/Jakarta',
                    'forecast_days' => 3,
                ]);

            if (! $response->successful()) {
                Log::warning('Prakiraan cuaca gagal diambil.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            return $response->json();
        } catch (Throwable $exception) {
            Log::error('Prakiraan cuaca gagal diambil.', [
                'pesan' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
