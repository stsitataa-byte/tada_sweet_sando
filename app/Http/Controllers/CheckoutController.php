<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $orderId = $request->session()->get('checkout_order_id');
        $order = $orderId ? Order::query()->with('items')->find($orderId) : null;

        if ($order && $order->user_id !== $request->user()?->id) {
            $order = null;
        }

        return view('checkout', [
            'cart'      => Cart::summary(),
            'confirmed' => $order !== null,
            'order'     => $order,
            'waUrl'     => $order ? $this->whatsappUrl($order) : null,
        ]);
    }

    public function store(Request $request)
    {
        $cart = Cart::summary();

        if (empty($cart['items'])) {
            return redirect()->route('shop')->with('notice', 'Keranjang masih kosong.');
        }

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'phone'   => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'address' => ['required', 'string', 'max:500'],
            'notes'   => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:COD'],
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka (8-20 digit).',
        ]);

        $order = DB::transaction(function () use ($cart, $data, $request) {
            $order = Order::query()->create([
                'user_id' => $request->user()?->id,
                'order_code' => 'TADA-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'customer_name' => $data['name'],
                'customer_email' => $request->user()?->email,
                'customer_phone' => $data['phone'],
                'customer_address' => $data['address'],
                'notes' => $data['notes'] ?? null,
                'subtotal' => $cart['total'],
                'shipping_cost' => 0,
                'total' => $cart['total'],
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'order_status' => 'pending',
            ]);

            foreach ($cart['items'] as $item) {
                $order->items()->create([
                    'product_id' => null,
                    'product_name' => $item['name'].' ('.$item['size_label'].')',
                    'quantity' => $item['qty'],
                    'product_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            return $order;
        });

        Cart::clear();

        return redirect()->route('checkout')
            ->with('checkout_order_id', $order->id);
    }

    private function whatsappUrl(Order $order): ?string
    {
        $number = preg_replace('/\D/', '', (string) config('sando.whatsapp'));
        if (! $number) {
            return null;
        }

        $lines = $order->items->map(fn ($item) => sprintf(
            '- %s x%d = %s',
            $item->product_name,
            $item->quantity,
            Cart::money((int) $item->subtotal)
        ));
        $message = "Halo TADA SWEETSANDO, saya ingin mengonfirmasi pesanan {$order->order_code}:\n"
            . $lines->implode("\n")
            . "\nTotal: " . Cart::money((int) $order->total)
            . "\n\nNama: " . $order->customer_name
            . "\nTelepon: " . $order->customer_phone
            . "\nAlamat: " . $order->customer_address
            . ($order->notes ? "\nCatatan: " . $order->notes : '');

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }
}