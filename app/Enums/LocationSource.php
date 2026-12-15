<?php

namespace App\Enums;

enum LocationSource: string
{
    case GpsBrowser = 'gps_browser';
    case LokasiWarung = 'lokasi_warung';
    case BawaanConfig = 'bawaan_config';

    /**
     * Label Bahasa Indonesia untuk ditampilkan di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::GpsBrowser => 'GPS browser',
            self::LokasiWarung => 'Lokasi warung',
            self::BawaanConfig => 'Cadangan config',
        };
    }
}
