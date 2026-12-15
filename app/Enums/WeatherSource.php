<?php

namespace App\Enums;

enum WeatherSource: string
{
    case Forecast = 'forecast';
    case Archive = 'archive';

    public function label(): string
    {
        return match ($this) {
            self::Forecast => 'Prakiraan',
            self::Archive => 'Arsip',
        };
    }
}
