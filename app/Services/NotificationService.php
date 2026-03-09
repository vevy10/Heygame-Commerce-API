<?php

namespace App\Services;

use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function sendOrderStatusUpdate(Order $order): void
    {
        $user = $order->user;

        if (! $user) {
            Log::warning('Order status notification skipped because user is missing.', [
                'order_id' => $order->id,
            ]);

            return;
        }

        if ($user->notification_channel === User::CHANNEL_SMS) {
            Log::info('SMS notification placeholder', [
                'user_id' => $user->id,
                'order_id' => $order->id,
                'status' => $order->status,
            ]);

            return;
        }

        Mail::to($user->email)->send(new OrderStatusChanged($order));
    }
}
