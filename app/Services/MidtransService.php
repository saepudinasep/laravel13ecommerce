<?php

namespace App\Services;

use App\Models\Order;
use DomainException;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class MidtransService
{
    private function serverKey(): string
    {
        $key = config('services.midtrans.server_key');
        if (! is_string($key) || $key === '') {
            throw new DomainException('Midtrans sandbox server key is not configured.');
        }

        return $key;
    }

    public function ensureConfigured(): void
    {
        if (! config('services.midtrans.client_key')) {
            throw new DomainException('Midtrans sandbox client key is not configured.');
        }
        $this->serverKey();
    }

    public function createToken(Order $order): string
    {
        $this->ensureConfigured();

        $response = Http::acceptJson()->withBasicAuth($this->serverKey(), '')->timeout(15)
            ->post('https://app.sandbox.midtrans.com/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $order->reference,
                    'gross_amount' => (int) $order->total,
                ],
                'credit_card' => ['secure' => true],
                // Samakan kedaluwarsa Midtrans dengan auto-cancel
                'expiry' => [
                    'start_time' => $order->created_at->format('Y-m-d H:i:s O'),
                    'unit' => 'hours',
                    'duration' => config('shop.payment_expiry_hours'),
                ],
            ])->throw();

        $token = $response->json('token');
        if (! is_string($token) || $token === '') {
            throw new UnexpectedValueException('Midtrans did not return a payment token.');
        }

        return $token;
    }

    public function verifySignature(array $notification): bool
    {
        // Notifikasi ditandatangani dengan Signature Secret Key, bukan Server Key
        $key = config('services.midtrans.signature_key') ?: $this->serverKey();

        $signature = hash('sha512', $notification['order_id'] . $notification['status_code'] . $notification['gross_amount'] . $key);

        return hash_equals($signature, $notification['signature_key']);
    }

    public function status(string $reference): array
    {
        $response = Http::acceptJson()->withBasicAuth($this->serverKey(), '')->timeout(15)
            ->get('https://api.sandbox.midtrans.com/v2/' . rawurlencode($reference) . '/status')->throw()->json();
        if (! is_array($response)) {
            throw new UnexpectedValueException('Midtrans returned an invalid transaction status.');
        }

        return $response;
    }
}
