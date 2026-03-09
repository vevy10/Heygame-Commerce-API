<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\Product;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(PlaceOrderRequest $request, NotificationService $notificationService): JsonResponse
    {
        $user = $request->user();
        $items = $request->validated('products');
        $productIds = collect($items)->pluck('id')->unique();
        $products = Product::query()->whereIn('id', $productIds)->get()->keyBy('id');

        $order = DB::transaction(function () use ($items, $products, $user) {
            $totalWithoutVat = 0;
            $totalWithVat = 0;
            $lineItems = [];

            foreach ($items as $line) {
                $product = $products->get($line['id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'products' => 'One or more products are invalid.',
                    ]);
                }

                if ($line['quantity'] > $product->quantity) {
                    throw ValidationException::withMessages([
                        'products' => "Product \"{$product->name}\" does not have enough stock.",
                    ]);
                }

                $totalWithoutVat += $product->price_without_vat * $line['quantity'];
                $totalWithVat += $product->price_with_vat * $line['quantity'];

                $lineItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'price_without_vat' => $product->price_without_vat,
                    'price_with_vat' => $product->price_with_vat,
                ];

                $product->decrement('quantity', $line['quantity']);
            }

            $order = Order::query()->create([
                'user_id' => $user->id,
                'status' => Order::STATUS_PENDING,
                'total_without_vat' => $totalWithoutVat,
                'total_with_vat' => $totalWithVat,
            ]);

            $order->items()->createMany($lineItems);

            return $order;
        });

        $order->loadMissing(['items.product']);

        $notificationService->sendOrderStatusUpdate($order);

        return response()->json($order->load(['user']), 201);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, NotificationService $notificationService): JsonResponse
    {
        $this->authorizeAdmin();

        $desiredStatus = $request->validated('status');

        if ($order->status === $desiredStatus) {
            return response()->json($order);
        }

        $order->update(['status' => $desiredStatus]);

        $notificationService->sendOrderStatusUpdate($order);

        return response()->json($order);
    }
}
