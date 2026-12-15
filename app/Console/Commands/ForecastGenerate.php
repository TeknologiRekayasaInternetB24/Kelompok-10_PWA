<?php

namespace App\Console\Commands;

use App\Enums\RiskMode;
use App\Services\ForecastService;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('forecast:generate {--tanggal= : Tanggal target (YYYY-MM-DD), default besok} {--mode= : Mode risiko hemat/seimbang/aman}')]
#[Description('Hitung dan simpan prediksi jumlah bebek untuk tanggal target')]
class ForecastGenerate extends Command
{
    public function handle(ForecastService $forecastService): int
    {
        $forecastService->perbaruiAktual(today()->subDay());

        $tanggal = $this->option('tanggal') ?: today()->addDay()->toDateString();
        $mode = $this->option('mode');

        if ($mode !== null && RiskMode::tryFrom((string) $mode) === null) {
            $this->components->error('Mode risiko tidak dikenal. Gunakan hemat, seimbang, atau aman.');

            return self::FAILURE;
        }

        $forecast = $forecastService->buat(
            Carbon::parse($tanggal),
            $mode !== null ? RiskMode::from((string) $mode) : null,
        );

        $this->components->info(sprintf(
            'Prediksi %s: %d ekor (rentang %d-%d), mode %s.',
            $forecast->tanggal_target->toDateString(),
            $forecast->prediksi,
            $forecast->rentang_min,
            $forecast->rentang_max,
            $forecast->mode->label(),
        ));

        return self::SUCCESS;
    }
}
