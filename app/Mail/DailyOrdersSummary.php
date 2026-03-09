<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

class DailyOrdersSummary extends Mailable
{
    public function __construct(
        public array $totals,
        public Collection $orders,
        public string $csvContent
    ) {
    }

    public function build()
    {
        $date = now()->format('Y-m-d');

        return $this->subject("Rapport quotidien des commandes — {$date}")
            ->view('emails.daily-orders-report')
            ->with([
                'totals' => $this->totals,
                'orders' => $this->orders,
                'reportDate' => $date,
            ])
            ->attachData(
                $this->csvContent,
                "orders-{$date}.csv",
                ['mime' => 'text/csv']
            );
    }
}
