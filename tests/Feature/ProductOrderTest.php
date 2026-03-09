<?php

namespace Tests\Feature;

use App\Mail\DailyOrdersSummary;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProductOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_products(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $payload = [
            'name' => 'Test Game',
            'barcode' => 'PROD-123',
            'type' => 'rpg',
            'quantity' => 25,
            'price_without_vat' => 49.99,
            'price_with_vat' => 59.99,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/products', $payload);

        $response->assertStatus(201)->assertJsonFragment([
            'name' => 'Test Game',
            'barcode' => 'PROD-123',
        ]);

        $productId = $response->json('id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/products/{$productId}", [
                'name' => 'Updated Game',
                'barcode' => 'PROD-456',
                'type' => 'fps',
                'quantity' => 10,
                'price_without_vat' => 39.99,
                'price_with_vat' => 47.99,
            ])
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Updated Game']);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/products/{$productId}")
            ->assertStatus(204);
    }

    public function test_user_can_place_order_and_receives_notification(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create(['quantity' => 10]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/orders', [
                'products' => [
                    ['id' => $product->id, 'quantity' => 3],
                ],
            ]);

        $response->assertStatus(201)->assertJsonStructure(['id', 'status']);

        Mail::assertSent(OrderStatusChanged::class, fn ($mail) => $mail->order->id === $response->json('id'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'quantity' => 7,
        ]);
    }

    public function test_admin_can_update_order_status_and_trigger_notification(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $product = Product::factory()->create(['quantity' => 5]);

        $orderResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/orders', [
                'products' => [
                    ['id' => $product->id, 'quantity' => 1],
                ],
            ]);

        $orderResponse->assertStatus(201);

        $orderId = $orderResponse->json('id');

        Mail::assertSent(OrderStatusChanged::class);

        Mail::fake();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/orders/{$orderId}/status", ['status' => Order::STATUS_PROCESSING])
            ->assertStatus(200)
            ->assertJsonFragment(['status' => Order::STATUS_PROCESSING]);

        Mail::assertSent(OrderStatusChanged::class, fn ($mail) => $mail->order->id === $orderId);
    }

    public function test_daily_report_command_sends_summary_to_admin(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'alerts@heygame.test',
        ]);

        $customer = User::factory()->create();
        $product = Product::factory()->create(['quantity' => 10]);

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/orders', [
                'products' => [
                    ['id' => $product->id, 'quantity' => 2],
                ],
            ])
            ->assertStatus(201);

        Mail::fake();

        $this->artisan('orders:daily-report')->assertExitCode(0);

        Mail::assertSent(DailyOrdersSummary::class, fn ($mail) => $mail->hasTo($admin->email) && $mail->totals['orders'] >= 1);
    }
}
