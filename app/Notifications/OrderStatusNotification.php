<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Order $order, public string $event)
    {
        // Kirim hanya setelah transaksi database selesai
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $number = "ORD-{$this->order->id}";
        [$subject, $line] = match ($this->event) {
            'created' => ["Pesanan {$number} dibuat", 'Pesanan Anda sudah kami terima.'],
            'paid' => ["Pembayaran {$number} diterima", 'Pembayaran Anda sudah kami terima. Pesanan akan segera diproses.'],
            'shipped' => ["Pesanan {$number} dikirim", 'Pesanan Anda sedang dalam pengiriman.'],
        };

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Halo {$notifiable->name},")
            ->line($line);

        foreach ($this->order->items as $item) {
            $mail->line("{$item->product_name} x {$item->quantity}");
        }

        $mail->line('Total: Rp ' . number_format($this->order->total, 0, ',', '.'));

        if ($this->event === 'created' && $this->order->payment_status === 'unpaid') {
            $deadline = $this->order->created_at
                ->addHours(config('shop.payment_expiry_hours'))
                ->timezone('Asia/Jakarta')->format('d-m-Y H:i');
            $mail->line("Bayar sebelum {$deadline} WIB agar pesanan tidak dibatalkan.");
        }

        if ($this->event === 'shipped') {
            $mail->line("Nomor resi ({$this->order->shipping_service}): {$this->order->tracking_number}");
        }

        return $mail
            ->action('Lihat Pesanan', route('orders.show', $this->order))
            ->salutation('Terima kasih, ' . config('app.name'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
