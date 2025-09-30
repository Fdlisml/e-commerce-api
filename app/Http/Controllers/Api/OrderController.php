<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Snap;

class OrderController extends Controller
{
    public function __construct()
    {
        // Konfigurasi Midtrans dari .env
        Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        Config::$isProduction = env('MIDTRANS_IS_PRODUCTION');
        Config::$isSanitized = env('MIDTRANS_IS_SANITIZED');
        Config::$is3ds = env('MIDTRANS_IS_3DS');
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $order = null;
        $transactionDetails = [];

        DB::beginTransaction();
        try {
            $totalPrice = 0;
            $orderItems = [];

            // Buat order baru
            $order = Order::create([
                'user_id' => $request->user()->id,
                'status' => 'pending',
                'total_price' => 0, // Akan di-update nanti
            ]);

            foreach ($request->items as $item) {
                $product = Product::find($item['id']);
                $itemTotalPrice = $product->price * $item['quantity'];
                $totalPrice += $itemTotalPrice;

                $order->details()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                ]);

                // Kurangi stok produk (opsional, tergantung logika bisnis)
                // $product->decrement('stock', $item['quantity']);

                $orderItems[] = [
                    'id' => $product->id,
                    'price' => (int) $product->price,
                    'quantity' => (int) $item['quantity'],
                    'name' => $product->name,
                ];
            }

            // Update total harga di order
            $order->update(['total_price' => $totalPrice]);

            // Persiapan data untuk Midtrans
            $midtransPayload = [
                'transaction_details' => [
                    'order_id' => 'ORDER-' . $order->id . '-' . time(),
                    'gross_amount' => (int) $totalPrice,
                ],
                'customer_details' => [
                    'first_name' => $request->user()->name,
                    'email' => $request->user()->email,
                ],
                'item_details' => $orderItems,
                'enabled_payments' => ['gopay', 'shopeepay', 'bank_transfer'],
            ];

            // Dapatkan Snap Token/URL dari Midtrans
            $snapToken = Snap::getSnapToken($midtransPayload);
            $order->update(['payment_snap_token' => $snapToken]);

            DB::commit();

            return response()->json([
                'message' => 'Checkout successful, please proceed to payment.',
                'order' => $order,
                'snap_token' => $snapToken
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Checkout failed: ' . $e->getMessage()], 500);
        }
    }

    // Riwayat Pemesanan
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('details.product') // Eager load details and product info
            ->latest()
            ->paginate(10);

        return response()->json($orders);
    }

    public function show(Request $request, Order $order)
    {
        // Pastikan order ini milik user yang sedang login
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Not Found'], 404);
        }

        return response()->json($order->load('details.product'));
    }
}
