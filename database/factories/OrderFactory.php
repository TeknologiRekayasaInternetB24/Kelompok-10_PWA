<?php

namespace Database\Factories;

use App\Enums\OrderSource;
use App\Enums\OrderType;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => now()->toDateString(),
            'tipe' => OrderType::DineIn,
            'pelanggan' => fake()->name(),
            'metode_bayar' => fake()->randomElement(['Tunai', 'QRIS', 'Transfer']),
            'total' => 0,
            'sumber' => OrderSource::Manual,
            'upload_id' => null,
            'is_preorder' => false,
            'tanggal_pengambilan' => null,
            'is_demo' => false,
        ];
    }

    public function preorder(?string $pickupDate = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_preorder' => true,
            'tanggal_pengambilan' => $pickupDate ?? now()->addDay()->toDateString(),
        ]);
    }

    public function bulk(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipe' => OrderType::Bulk,
            'metode_bayar' => 'Transfer',
        ]);
    }

    public function dariOcr(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sumber' => OrderSource::Ocr,
        ]);
    }

    public function demo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_demo' => true,
        ]);
    }
}
