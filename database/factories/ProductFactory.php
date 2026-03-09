<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $types = ['fps', 'rpg', 'rts', 'sports'];
        $priceWithoutVat = $this->faker->randomFloat(2, 10, 80);

        return [
            'name' => $this->faker->words(2, true),
            'barcode' => $this->faker->unique()->ean8(),
            'type' => $this->faker->randomElement($types),
            'quantity' => $this->faker->numberBetween(5, 100),
            'price_without_vat' => round($priceWithoutVat, 2),
            'price_with_vat' => round($priceWithoutVat * 1.2, 2),
        ];
    }
}
