<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'transaction_id',
        'payment_type',
        'status',
        'fraud_status',
        'amount',
        'response',
        'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'response' => 'array', 'paid_at' => 'datetime'];
    }

    /** Simpan status terbaru dari respons Midtrans yang sudah diverifikasi. */
    public static function record(Order $order, array $status): void
    {
        $payment = static::firstOrNew([
            'order_id' => $order->id,
            'transaction_id' => $status['transaction_id'] ?? null,
        ]);
        $state = strtolower($status['transaction_status']);

        $payment->fill([
            'payment_type' => $status['payment_type'] ?? null,
            'status' => $state,
            'fraud_status' => $status['fraud_status'] ?? null,
            'amount' => $status['gross_amount'],
            'response' => collect($status)->except('signature_key')->all(),
        ]);

        if (in_array($state, ['settlement', 'capture'], true) && ($status['fraud_status'] ?? 'accept') === 'accept') {
            $payment->paid_at ??= now();
        }

        $payment->save();
    }
}
