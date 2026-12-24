<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans, OrderService $orders): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => ['required', 'string', 'max:50'],
            'status_code' => ['required', 'string', 'max:3'],
            'gross_amount' => ['required', 'string', 'max:30'],
            'signature_key' => ['required', 'string', 'size:128'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Invalid notification.'], 422);
        }
        $data = $validator->validated();
        if (! $midtrans->verifySignature($data)) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $order = Order::where('reference', $data['order_id'])->firstOrFail();

        $verified = DB::transaction(function () use ($order, $data, $midtrans, $orders) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $status = $midtrans->status($data['transaction_id'] ?? $data['order_id']);
            $amount = (string) ($status['gross_amount'] ?? '');
            if (($status['order_id'] ?? null) !== $order->reference
                || ! preg_match('/^([0-9]+)(?:\\.0{1,2})?$/', $amount, $matches)
                || (int) $matches[1] !== (int) $order->total
                || (isset($status['currency']) && $status['currency'] !== 'IDR')
                || ! is_string($status['transaction_status'] ?? null)
            ) {
                return false;
            }
            $state = strtolower($status['transaction_status']);
            $fraud = $status['fraud_status'] ?? null;

            if (($status['status_code'] ?? null) === '200'
                && (($state === 'settlement' && ($fraud === null || $fraud === 'accept')) || ($state === 'capture' && $fraud === 'accept'))
                && $order->status !== 'cancelled'
            ) {
                $order->payment_status = 'paid';
                $order->save();
            } elseif (in_array($state, ['cancel', 'expire', 'deny', 'failure'], true)) {
                $order->payment_status = 'failed';
                $order->save();
                if ($order->status === 'pending') {
                    $orders->cancelLocked($order);
                }
            } elseif (in_array($state, ['refund', 'chargeback', 'partial_refund', 'partial_chargeback'], true)) {
                $order->payment_status = $state;
                $order->save();
            } elseif (! in_array($state, ['pending', 'authorize', 'capture', 'settlement'], true)) {
                return false;
            }

            Payment::record($order, $status);

            return true;
        }, attempts: 3);

        if (! $verified) {
            return response()->json(['message' => 'Transaction verification failed.'], 422);
        }

        return response()->json(['message' => 'Notification processed.']);
    }
}
