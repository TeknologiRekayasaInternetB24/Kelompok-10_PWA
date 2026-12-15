<?php

namespace App\Enums;

enum RiskMode: string
{
    case Hemat = 'hemat';
    case Seimbang = 'seimbang';
    case Aman = 'aman';

    public function label(): string
    {
        return match ($this) {
            self::Hemat => 'Hemat',
            self::Seimbang => 'Seimbang',
            self::Aman => 'Aman',
        };
    }

    /**
     * Buffer tambahan sebagai persentase dari baseline.
     */
    public function bufferPercentage(): float
    {
        return match ($this) {
            self::Hemat => 0.00,
            self::Seimbang => 0.05,
            self::Aman => 0.10,
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Hemat => 'Buffer kecil, meminimalkan sisa tidak terjual.',
            self::Seimbang => 'Buffer sedang, aman untuk hari normal dan akhir pekan.',
            self::Aman => 'Buffer besar, menjaga stok saat potensi lonjakan tinggi.',
        };
    }
}
