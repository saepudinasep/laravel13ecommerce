<?php

namespace App\Models;

use App\Notifications\OrderStatusNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected static function booted(): void
    {
        static::created(fn(Order $order) => $order->notifyCustomer('created'));

        static::updated(function (Order $order) {
            if ($order->wasChanged('payment_status') && $order->payment_status === 'paid') {
                $order->notifyCustomer('paid');
            }
            if ($order->status === 'shipped' && $order->wasChanged(['status', 'tracking_number'])) {
                $order->notifyCustomer('shipped');
            }
        });
    }

    private function notifyCustomer(string $event): void
    {
        $this->user?->notify(new OrderStatusNotification($this, $event));
    }

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping_cost' => 'integer',
            'tax' => 'decimal:2',
            'total' => 'integer',
            'payment_request_started_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
