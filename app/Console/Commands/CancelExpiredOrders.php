<?php

namespace App\Console\Commands;

// use Illuminate\Console\Attributes\Description;
// use Illuminate\Console\Attributes\Signature;

use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

// #[Signature('app:cancel-expired-orders')]
// #[Description('Command description')]
class CancelExpiredOrders extends Command
{
    /**
     * Execute the console command.
     */
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Batalkan pesanan yang tidak dibayar melewati batas waktu dan kembalikan stok';

    public function handle(MidtransService $midtrans, OrderService $orders): int
    {
        $cutoff = now()->subHours(config('shop.payment_expiry_hours'));
        $cancelled = 0;

        $query = Order::where('status', 'pending')
            ->where('payment_status', 'unpaid')
            ->where('created_at', '<=', $cutoff);

        foreach ($query->lazyById() as $order) {
            try {
                if ($this->canCancel($order, $midtrans, $cutoff)) {
                    $cancelled += (int) $this->cancel($order, $orders);
                }
            } catch (Throwable $exception) {
                // Status pembayaran tidak pasti: jangan dibatalkan, coba lagi nanti
                report($exception);
            }
        }

        $this->info("Pesanan dibatalkan: {$cancelled}");

        return self::SUCCESS;
    }

    private function canCancel(Order $order, MidtransService $midtrans, $cutoff): bool
    {
        if (! $order->snap_token && ! $order->payment_request_started_at) {
            return true;
        }

        try {
            $status = $midtrans->status($order->reference);
        } catch (RequestException $exception) {
            if ($exception->response->status() !== 404) {
                throw $exception;
            }
            $status = ['status_code' => '404'];
        }

        if (($status['status_code'] ?? null) === '404') {
            // Belum memilih metode bayar. Beri jeda 1 jam sejak token diminta.
            return ! $order->payment_request_started_at
                || $order->payment_request_started_at->lte($cutoff->copy()->subHour());
        }

        $state = $status['transaction_status'] ?? null;
        if (in_array($state, ['settlement', 'capture'], true)) {
            Log::warning('Order lewat batas waktu tetapi ada pembayaran di Midtrans.', ['order_id' => $order->id]);
        }

        // Status pending dibiarkan sampai Midtrans menyatakan kedaluwarsa
        return in_array($state, ['expire', 'cancel', 'deny', 'failure'], true);
    }

    private function cancel(Order $order, OrderService $orders): bool
    {
        return DB::transaction(function () use ($order, $orders) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();
            // Berubah selama pengecekan: lewati dulu
            if (
                ! $fresh || $fresh->status !== 'pending' || $fresh->payment_status !== 'unpaid'
                || $fresh->snap_token !== $order->snap_token
            ) {
                return false;
            }
            $orders->cancelLocked($fresh);

            return true;
        }, attempts: 3);
    }
}
