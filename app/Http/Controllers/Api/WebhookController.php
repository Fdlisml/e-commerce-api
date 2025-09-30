<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Midtrans\Config;
use Midtrans\Notification;

class WebhookController extends Controller
{
    public function handle(Request $request)
    {
        // Set konfigurasi Midtrans
        Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        Config::$isProduction = env('MIDTRANS_IS_PRODUCTION');

        try {
            // Buat instance notifikasi Midtrans
            $notification = new Notification();

            $status = $notification->transaction_status;
            $type = $notification->payment_type;
            $orderId = $notification->order_id;
            $fraud = $notification->fraud_status;

            // Ekstrak ID order dari 'ORDER-123-timestamp'
            $orderIdParts = explode('-', $orderId);
            $order = Order::find($orderIdParts[1]);

            if (!$order) {
                return response()->json(['message' => 'Order not found.'], 404);
            }

            // Logika untuk handle status pembayaran
            if ($status == 'capture') {
                if ($type == 'credit_card') {
                    if ($fraud == 'challenge') {
                        $order->update(['status' => 'challenge']);
                    } else {
                        $order->update(['status' => 'success']);
                    }
                }
            } else if ($status == 'settlement') {
                // Pembayaran berhasil (untuk non-kartu kredit)
                $order->update(['status' => 'success']);
            } else if ($status == 'pending') {
                $order->update(['status' => 'pending']);
            } else if ($status == 'deny') {
                $order->update(['status' => 'denied']);
            } else if ($status == 'expire') {
                $order->update(['status' => 'expired']);
            } else if ($status == 'cancel') {
                $order->update(['status' => 'cancelled']);
            }

            return response()->json(['message' => 'Webhook successfully handled.']);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Error handling webhook: ' . $e->getMessage()], 500);
        }
    }
}
