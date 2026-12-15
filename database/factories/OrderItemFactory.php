<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'qty' => 2,
            'harga' => 28000,
        ];
    }

    public function untukProduk(Product $product, int $qty = 1): static
    {
        return $this->state(fn (array $attributes): array => [
            'product_id' => $product->getKey(),
            'qty' => $qty,
            'harga' => $product->harga,
        ]);
    }
}
