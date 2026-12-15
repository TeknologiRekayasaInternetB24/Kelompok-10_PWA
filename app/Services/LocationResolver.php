<?php

namespace App\Services;

use App\Enums\LocationSource;
use App\Models\Setting;
use App\Models\User;

class LocationResolver
{
    /**
     * Koordinat GPS browser dianggap kedaluwarsa setelah 24 jam.
     */
    public const MAX_AGE_HOURS = 24;

    /**
     * Tentukan lokasi cuaca dengan urutan prioritas:
     *
     * 1. Koordinat GPS terbaru dari browser admin di tabel users. Koordinat
     *    hanya dipakai jika location_updated_at masih dalam 24 jam terakhir.
     * 2. Lokasi tetap warung di tabel settings.
     * 3. BUSINESS_LATITUDE / BUSINESS_LONGITUDE dari config (cadangan .env).
     *
     * Saat dijalankan tanpa sesi login (scheduler/Artisan), koordinat GPS
     * admin terbaru tetap dipakai agar hasilnya sama dengan tampilan
     * dashboard. Jika tidak ada GPS yang masih segar, lokasi warung dipakai.
     *
     * @return array{latitude: float, longitude: float, location_name: ?string, sumber: string}|null
     */
    public function resolve(?User $user = null): ?array
    {
        $user = $user instanceof User ? $user : auth()->user();
        $user = $user instanceof User ? $user : null;

        return $this->fromBrowser($user ?? $this->penggunaGpsTerbaru())
            ?? $this->fromSetting()
            ?? $this->fromConfig();
    }

    /**
     * Admin dengan koordinat GPS paling baru yang masih dalam batas umur.
     */
    private function penggunaGpsTerbaru(): ?User
    {
        return User::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('location_updated_at', '>', now()->subHours(self::MAX_AGE_HOURS))
            ->latest('location_updated_at')
            ->first();
    }

    /**
     * @return array{latitude: float, longitude: float, location_name: ?string, sumber: string}|null
     */
    private function fromBrowser(?User $user): ?array
    {
        if (! $user instanceof User || $user->latitude === null || $user->longitude === null) {
            return null;
        }

        if ($user->location_updated_at === null
            || $user->location_updated_at->lte(now()->subHours(self::MAX_AGE_HOURS))) {
            return null;
        }

        return $this->result(
            latitude: (float) $user->latitude,
            longitude: (float) $user->longitude,
            locationName: $user->location_name,
            source: LocationSource::GpsBrowser,
        );
    }

    /**
     * @return array{latitude: float, longitude: float, location_name: ?string, sumber: string}|null
     */
    private function fromSetting(): ?array
    {
        $setting = Setting::query()->first();

        if ($setting === null || $setting->latitude === null || $setting->longitude === null) {
            return null;
        }

        return $this->result(
            latitude: (float) $setting->latitude,
            longitude: (float) $setting->longitude,
            locationName: $setting->location_name,
            source: LocationSource::LokasiWarung,
        );
    }

    /**
     * @return array{latitude: float, longitude: float, location_name: ?string, sumber: string}|null
     */
    private function fromConfig(): ?array
    {
        $latitude = config('catat_bebek.usaha.latitude');
        $longitude = config('catat_bebek.usaha.longitude');

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }

        return $this->result(
            latitude: $latitude,
            longitude: $longitude,
            locationName: config('catat_bebek.usaha.location_name'),
            source: LocationSource::BawaanConfig,
        );
    }

    /**
     * @return array{latitude: float, longitude: float, location_name: ?string, sumber: string}
     */
    private function result(
        float $latitude,
        float $longitude,
        ?string $locationName,
        LocationSource $source,
    ): array {
        $locationName = $locationName !== null && trim($locationName) !== ''
            ? trim($locationName)
            : null;

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'location_name' => $locationName,
            'sumber' => $source->value,
        ];
    }
}
