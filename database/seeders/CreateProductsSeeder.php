<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CreateProductsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $json = File::get(storage_path('app/private/products.json'));
        $products = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        foreach ($products as $payload) {
            Product::query()->updateOrCreate(
                ['barcode' => $payload['barcode']],
                [
                    'name' => $payload['name'],
                    'type' => $payload['type'],
                    'price_without_vat' => $payload['price_without_vat'],
                    'price_with_vat' => $payload['price_with_vat'],
                    'quantity' => $payload['quantity'] ?? 100,
                ]
            );
        }
    }
}
