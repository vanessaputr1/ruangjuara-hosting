<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $paymentType = $payload['payment_type'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;

        if (!$orderId || !$signatureKey) {
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        // Validasi Signature Key resmi dari Midtrans
        $serverKey = config('services.midtrans.server_key');
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if (!hash_equals($expectedSignature, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $transaction = Transaction::where('order_id', $orderId)->first();
        if (!$transaction) {
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        DB::transaction(function () use ($transaction, $transactionStatus, $paymentType, $fraudStatus) {
            $event = Event::find($transaction->event_id);

            $mappedStatus = match ($transactionStatus) {
                'capture' => ($fraudStatus === 'challenge') ? 'pending' : 'settlement',
                'settlement' => 'settlement',
                'pending' => 'pending',
                'expire' => 'expired',
                'cancel', 'deny' => 'failed',
                'refund' => 'refunded',
                default => $transaction->payment_status,
            };

            $transaction->update([
                'payment_status' => $mappedStatus,
                'transaction_status' => $transactionStatus,
                'payment_method' => $paymentType,
                'paid_at' => $mappedStatus === 'settlement' ? now() : $transaction->paid_at,
            ]);

            if ($event && $mappedStatus === 'settlement' && $event->publication_status === 'waiting_payment') {
                $event->update([
                    'publication_status' => 'waiting_final_approval',
                ]);

                EventStatusHistory::create([
                    'event_id' => $event->id,
                    'old_status' => 'waiting_payment',
                    'new_status' => 'waiting_final_approval',
                    'note' => 'Pembayaran Midtrans terkonfirmasi lunas (' . ($paymentType ?? 'online') . '). Menunggu ACC Final Admin.',
                ]);
            }
        });

        return response()->json(['message' => 'Webhook processed successfully']);
    }
}