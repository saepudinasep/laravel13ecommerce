@php
    $payments = \App\Models\Payment::where('order_id', $order->id)->latest('updated_at')->get();
@endphp
<div class="bg-white p-4 rounded my-4 text-sm">
    <h3 class="font-bold mb-2">Payment History</h3>
    @forelse ($payments as $payment)
        <p class="border-b py-2">
            {{ $payment->updated_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} ·
            {{ $payment->payment_type ?? '-' }} · <strong>{{ $payment->status }}</strong> ·
            Rp {{ number_format($payment->amount, 0, ',', '.') }}
        </p>
    @empty
        <p class="text-gray-500">No payment notification yet.</p>
    @endforelse
</div>
