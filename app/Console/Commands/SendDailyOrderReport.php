<?php

namespace App\Console\Commands;

use App\Mail\DailyOrdersSummary;
use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class SendDailyOrderReport extends Command
{
    protected $signature = 'orders:daily-report';

    protected $description = 'Envoie le rapport quotidien des commandes aux administrateurs.';

    public function handle(): int
    {
        $today = now()->startOfDay();

        $orders = Order::query()
            ->with(['user', 'items.product'])
            ->where('placed_at', '>=', $today)
            ->orderBy('placed_at')
            ->get();

        $totals = [
            'orders' => $orders->count(),
            'total_without_vat' => $orders->sum('total_without_vat'),
            'total_with_vat' => $orders->sum('total_with_vat'),
        ];

        $csv = $this->buildCsv($orders);

        $admins = User::admins()->get();

        if ($admins->isEmpty()) {
            $this->warn('Aucun administrateur trouvé pour recevoir le rapport.');

            return self::SUCCESS;
        }

        foreach ($admins as $admin) {
            Mail::to($admin->email)->send(new DailyOrdersSummary($totals, $orders, $csv));
        }

        $this->info('Le rapport quotidien a été envoyé aux administrateurs.');

        return self::SUCCESS;
    }

    private function buildCsv(Collection $orders): string
    {
        $lines = [
            ['order_id', 'customer_email', 'status', 'placed_at', 'total_without_vat', 'total_with_vat', 'products'],
        ];

        foreach ($orders as $order) {
            $lines[] = [
                $order->id,
                $order->user?->email,
                $order->status,
                $order->placed_at?->toIso8601String(),
                $order->total_without_vat,
                $order->total_with_vat,
                $order->items->map(fn ($item) => "{$item->product->name} x{$item->quantity}")->join(' | '),
            ];
        }

        return collect($lines)
            ->map(fn (array $row) => $this->escapeCsvRow($row))
            ->implode("\n");
    }

    private function escapeCsvRow(array $row): string
    {
        return implode(',', array_map(function ($value) {
            $escaped = str_replace('"', '""', (string) $value);

            return '"' . $escaped . '"';
        }, $row));
    }
}
