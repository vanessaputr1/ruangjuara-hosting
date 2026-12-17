<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction as MidtransTransaction;

class OrganizerTransactionController extends Controller
{
    public function pay(Event $event): View|RedirectResponse
    {
        $organizer = Auth::guard('organizer')->user();

        if ($event->organizer_id !== $organizer->id) {
            abort(403, 'Anda tidak memiliki hak akses terhadap tagihan kegiatan ini.');
        }

        if ($event->publication_status !== 'waiting_payment') {
            return redirect()->route('organizer.events.show', $event)
                ->with('warning', 'Kegiatan ini tidak sedang dalam status Menunggu Pembayaran.');
        }

        $transaction = Transaction::where('event_id', $event->id)->first();
        if (!$transaction) {
            return redirect()->route('organizer.events.show', $event)
                ->with('warning', 'Data tagihan transaksi belum diterbitkan oleh Admin.');
        }

        // Konfigurasi SDK Midtrans
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        $snapError = null;
        $snapToken = $transaction->snap_token;

        // Buat Snap Token baru jika belum ada dan Server Key sudah diisi
        if (empty($snapToken) && !empty(Config::$serverKey)) {
            try {
                $params = [
                    'transaction_details' => [
                        'order_id' => $transaction->order_id,
                        'gross_amount' => (int) $transaction->amount,
                    ],
                    'customer_details' => [
                        'first_name' => $organizer->organization_name,
                        'email' => $organizer->official_email,
                        'phone' => $organizer->phone,
                    ],
                    'item_details' => [
                        [
                            'id' => 'PUB-' . $event->id,
                            'price' => (int) $transaction->amount,
                            'quantity' => 1,
                            'name' => Str::limit('Biaya Publikasi: ' . $event->title, 50),
                        ],
                    ],
                    'callbacks' => [
                        'finish' => route('organizer.transactions.check', $event),
                    ],
                ];

                $snapToken = Snap::getSnapToken($params);
                $transaction->update(['snap_token' => $snapToken]);
            } catch (\Throwable $e) {
                $snapError = 'Gagal terhubung ke Midtrans Snap: ' . $e->getMessage();
            }
        } elseif (empty(Config::$serverKey)) {
            $snapError = 'MIDTRANS_SERVER_KEY belum diisi pada file .env. Anda tetap dapat menggunakan tombol Simulasi Pembayaran Lunas (Mode Localhost) di bawah ini.';
        }

        // Auto-Check: Jika sudah punya snap_token, cek langsung ke Midtrans saat halaman dibuka
        if (!empty($snapToken) && !empty(Config::$serverKey)) {
            try {
                $status = MidtransTransaction::status($transaction->order_id);
                $transactionStatus = $status->transaction_status ?? null;
                $paymentType = $status->payment_type ?? null;
                $fraudStatus = $status->fraud_status ?? null;

                $isSettled = ($transactionStatus === 'settlement')
                    || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge');

                if ($isSettled) {
                    DB::transaction(function () use ($event, $transaction, $transactionStatus, $paymentType) {
                        $transaction->update([
                            'payment_status' => 'settlement',
                            'transaction_status' => $transactionStatus,
                            'payment_method' => $paymentType ?? $transaction->payment_method,
                            'paid_at' => now(),
                        ]);

                        $event->update([
                            'publication_status' => 'waiting_final_approval',
                        ]);

                        EventStatusHistory::create([
                            'event_id' => $event->id,
                            'old_status' => 'waiting_payment',
                            'new_status' => 'waiting_final_approval',
                            'note' => 'Pembayaran Midtrans terkonfirmasi lunas (' . ($paymentType ?? 'online') . '). Menunggu ACC Final Admin.',
                        ]);
                    });

                    return redirect()->route('organizer.events.show', $event)
                        ->with('success', 'Pembayaran berhasil dikonfirmasi lunas! Kegiatan kini masuk ke antrean ACC Final Admin.');
                }
            } catch (\Throwable $e) {
                // Abaikan jika transaksi belum pernah dibuat di server Midtrans (404)
            }
        }

        return view('organizer.transactions.pay', compact('event', 'transaction', 'snapToken', 'snapError'));
    }

    /**
     * Mengecek & menyinkronkan status transaksi langsung ke API Midtrans (Redirect)
     */
    public function checkStatus(Event $event): RedirectResponse
    {
        $organizer = Auth::guard('organizer')->user();

        if ($event->organizer_id !== $organizer->id) {
            abort(403, 'Anda tidak memiliki hak akses terhadap tagihan kegiatan ini.');
        }

        $transaction = Transaction::where('event_id', $event->id)->firstOrFail();

        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');

        try {
            $status = MidtransTransaction::status($transaction->order_id);
            $transactionStatus = $status->transaction_status ?? null;
            $paymentType = $status->payment_type ?? null;
            $fraudStatus = $status->fraud_status ?? null;

            $mappedStatus = match ($transactionStatus) {
                'capture' => ($fraudStatus === 'challenge') ? 'pending' : 'settlement',
                'settlement' => 'settlement',
                'pending' => 'pending',
                'expire' => 'expired',
                'cancel', 'deny' => 'failed',
                'refund' => 'refunded',
                default => $transaction->payment_status,
            };

            DB::transaction(function () use ($event, $transaction, $mappedStatus, $transactionStatus, $paymentType) {
                $transaction->update([
                    'payment_status' => $mappedStatus,
                    'transaction_status' => $transactionStatus,
                    'payment_method' => $paymentType ?? $transaction->payment_method,
                    'paid_at' => $mappedStatus === 'settlement' ? now() : $transaction->paid_at,
                ]);

                if ($mappedStatus === 'settlement' && $event->publication_status === 'waiting_payment') {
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

            if ($mappedStatus === 'settlement') {
                return redirect()->route('organizer.events.show', $event)
                    ->with('success', 'Pembayaran berhasil dikonfirmasi lunas! Kegiatan kini masuk ke antrean ACC Final Admin.');
            }

            return back()->with('warning', 'Status pembayaran saat ini: ' . strtoupper($transactionStatus ?? $mappedStatus));
        } catch (\Throwable $e) {
            return back()->with('warning', 'Gagal mengecek status ke Midtrans: ' . $e->getMessage());
        }
    }

    /**
     * Endpoint JSON untuk auto-polling dari halaman pembayaran (solusi 1x bayar langsung beres)
     */
    public function checkStatusJson(Event $event): JsonResponse
    {
        $organizer = Auth::guard('organizer')->user();
        if ($event->organizer_id !== $organizer->id) {
            return response()->json(['status' => 'forbidden'], 403);
        }

        $transaction = Transaction::where('event_id', $event->id)->first();
        if (!$transaction) {
            return response()->json(['status' => 'not_found'], 404);
        }

        if ($transaction->payment_status === 'settlement') {
            return response()->json([
                'status' => 'settlement',
                'redirect' => route('organizer.events.show', $event),
            ]);
        }

        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');

        try {
            $status = MidtransTransaction::status($transaction->order_id);
            $transactionStatus = $status->transaction_status ?? null;
            $paymentType = $status->payment_type ?? null;
            $fraudStatus = $status->fraud_status ?? null;

            $isSettled = ($transactionStatus === 'settlement')
                || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge');

            if ($isSettled) {
                DB::transaction(function () use ($event, $transaction, $transactionStatus, $paymentType) {
                    $transaction->update([
                        'payment_status' => 'settlement',
                        'transaction_status' => $transactionStatus,
                        'payment_method' => $paymentType ?? $transaction->payment_method,
                        'paid_at' => now(),
                    ]);

                    if ($event->publication_status === 'waiting_payment') {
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

                return response()->json([
                    'status' => 'settlement',
                    'redirect' => route('organizer.events.show', $event),
                ]);
            }

            return response()->json(['status' => $transactionStatus ?? 'pending']);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'pending']);
        }
    }

    /**
     * Helper khusus environment local untuk menguji alur pasca-bayar tanpa Ngrok/webhook publik
     */
    public function simulateSettlement(Event $event): RedirectResponse
    {
        if (!app()->environment('local')) {
            abort(403, 'Simulasi pembayaran hanya tersedia di mode pengembangan lokal (local).');
        }

        $organizer = Auth::guard('organizer')->user();
        if ($event->organizer_id !== $organizer->id) {
            abort(403);
        }

        $transaction = Transaction::where('event_id', $event->id)->firstOrFail();

        DB::transaction(function () use ($event, $transaction) {
            $transaction->update([
                'payment_status' => 'settlement',
                'transaction_status' => 'settlement',
                'payment_method' => 'sandbox_simulation',
                'paid_at' => now(),
            ]);

            $event->update([
                'publication_status' => 'waiting_final_approval',
            ]);

            EventStatusHistory::create([
                'event_id' => $event->id,
                'old_status' => 'waiting_payment',
                'new_status' => 'waiting_final_approval',
                'note' => 'Pembayaran terkonfirmasi lunas (Simulasi Localhost). Menunggu ACC Final dari Admin.',
            ]);
        });

        return redirect()->route('organizer.events.show', $event)
            ->with('success', 'Simulasi pembayaran berhasil! Status kegiatan berubah menjadi Lunas / Menunggu ACC Final Admin.');
    }
}