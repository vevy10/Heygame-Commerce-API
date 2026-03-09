<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;

class OrderStatusChanged extends Mailable
{
    public function __construct(public Order $order)
    {
    }

    public function build()
    {
        return $this->subject("Statut de votre commande #{$this->order->id}")
            ->view('emails.order-status-changed')
            ->with(['order' => $this->order]);
    }
}
