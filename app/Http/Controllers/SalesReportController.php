<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SalesReportController extends Controller
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const LOW_STOCK = 5;

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $orders = $this->paidOrders($from, $to)->with('items')->get();

        // Isi tanggal tanpa penjualan dengan nol
        $daily = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $daily[$day->format('Y-m-d')] = 0;
        }
        foreach ($orders as $order) {
            $daily[$order->created_at->copy()->timezone(self::TIMEZONE)->format('Y-m-d')] += (int) $order->total;
        }

        $topProducts = $orders->flatMap->items
            ->groupBy('product_name')
            ->map(fn($items, $name) => [
                'name' => $name,
                'quantity' => $items->sum('quantity'),
                'sales' => $items->sum(fn($item) => $item->quantity * $item->unit_price),
            ])
            ->sortByDesc('quantity')->take(10)->values();

        return view('admin.reports', [
            'from' => $from,
            'to' => $to,
            'daily' => $daily,
            'topProducts' => $topProducts,
            'total' => $orders->sum('total'),
            'count' => $orders->count(),
            'lowProducts' => Product::where('status', true)->where('quantity', '<=', self::LOW_STOCK)->orderBy('quantity')->get(),
            'lowVariants' => ProductVariant::with('product')->where('is_default', false)->where('is_active', true)
                ->where('quantity', '<=', self::LOW_STOCK)->orderBy('quantity')->get(),
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $query = $this->paidOrders($from, $to)->with('user');

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Order', 'Date', 'Customer', 'Subtotal', 'Discount', 'Tax', 'Shipping', 'Total'], escape: '');
            foreach ($query->lazyById() as $order) {
                $name = (string) $order->user?->name;
                // Cegah nama dibaca sebagai rumus oleh spreadsheet
                if (preg_match('/^[=+\-@\t\r]/', $name)) {
                    $name = "'" . $name;
                }
                fputcsv($file, [
                    "ORD-{$order->id}",
                    $order->created_at->copy()->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
                    $name,
                    $order->subtotal,
                    $order->discount,
                    $order->tax,
                    $order->shipping_cost,
                    $order->total,
                ], escape: '');
            }
            fclose($file);
        }, "sales-{$from->format('Ymd')}-{$to->format('Ymd')}.csv", ['Content-Type' => 'text/csv']);
    }

    private function paidOrders(Carbon $from, Carbon $to)
    {
        return Order::where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [
                $from->copy()->timezone(config('app.timezone')),
                $to->copy()->timezone(config('app.timezone')),
            ]);
    }

    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);
        $to = Carbon::parse($data['to'] ?? now(self::TIMEZONE)->format('Y-m-d'), self::TIMEZONE)->endOfDay();
        $from = Carbon::parse($data['from'] ?? $to->copy()->subDays(29)->format('Y-m-d'), self::TIMEZONE)->startOfDay();
        abort_if($from->gt($to) || $from->diffInDays($to) > 367, 422, 'Invalid date range (maximum one year).');

        return [$from, $to];
    }
}
