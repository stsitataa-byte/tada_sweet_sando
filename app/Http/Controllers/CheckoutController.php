<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        return view('checkout', [
            'cart' => $request->session()->get('checkout_cart', Cart::summary()),
            'confirmed' => $request->session()->get('checkout_confirmed', false),
            'order' => $request->session()->get('checkout_order'),
            'waUrl' => $request->session()->get('checkout_wa_url'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cart = Cart::summary();

        if (empty($cart['items'])) {
            return redirect()->route('shop')->with('notice', 'Keranjang masih kosong.');
        }

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'phone'   => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'notes'   => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cash,dana,gopay'],
            'payment_proof' => [
                'exclude_if:payment_method,cash',
                'required_if:payment_method,dana,gopay',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka (8-20 digit).',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'payment_proof.required_if' => 'Unggah bukti transfer untuk pembayaran DANA atau GoPay.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, WebP, atau PDF.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $storedPath = $request->file('payment_proof')->store('payment-proofs', 'local');
            if ($storedPath === false) {
                throw new RuntimeException('Bukti pembayaran gagal disimpan. Silakan coba lagi.');
            }

            $proofPath = $storedPath;
        }

        $databaseCommitted = false;
        try {
            $order = DB::transaction(function () use ($cart, $data, $request, $proofPath) {
                $user = $request->user();
                $inventoryProducts = [];
                foreach ($cart['items'] as $item) {
                    $menuProduct = Cart::product($item['slug']);
                    $inventorySlug = $menuProduct['inventory_slug'] ?? null;
                    if (! $inventorySlug) {
                        continue;
                    }

                    $inventory = Product::query()
                        ->where('slug', $inventorySlug)
                        ->lockForUpdate()
                        ->first();
                    if (! $inventory) {
                        continue;
                    }
                    if (! $inventory->is_active || $inventory->stock < $item['qty']) {
                        throw ValidationException::withMessages([
                            'cart' => 'Stok '.$menuProduct['name'].' tidak mencukupi. Silakan periksa jumlah pesanan.',
                        ]);
                    }

                    $inventory->decrement('stock', $item['qty']);
                    $inventoryProducts[$item['slug']] = $inventory->id;
                }

                $order = Order::create([
                    'user_id' => $user?->id,
                    'order_code' => 'TADA-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                    'customer_name' => $data['name'],
                    'customer_email' => $user?->email,
                    'customer_phone' => $data['phone'],
                    'customer_address' => null,
                    'notes' => $data['notes'] ?? null,
                    'subtotal' => $cart['total'],
                    'shipping_cost' => 0,
                    'total' => $cart['total'],
                    'payment_method' => $data['payment_method'],
                    'payment_status' => 'pending',
                    'payment_proof_path' => $proofPath,
                    'order_status' => 'pending',
                ]);

                foreach ($cart['items'] as $item) {
                    $order->items()->create([
                        'product_id' => $inventoryProducts[$item['slug']] ?? null,
                        'product_name' => $item['name'],
                        'product_size' => $item['size_label'],
                        'quantity' => $item['qty'],
                        'product_price' => $item['unit_price'],
                        'subtotal' => $item['subtotal'],
                    ]);
                }

                return $order;
            });
            $databaseCommitted = true;
        } finally {
            if (! $databaseCommitted && $proofPath !== null) {
                Storage::disk('local')->delete($proofPath);
            }
        }

        $lines = array_map(
            fn (array $item): string => sprintf(
                '- %s %s x%d = %s',
                $item['name'],
                $item['size_label'],
                $item['qty'],
                $item['subtotal_text'],
            ),
            $cart['items'],
        );
        $paymentLabels = [
            'cash' => 'Cash',
            'dana' => 'DANA',
            'gopay' => 'GoPay',
        ];
        $message = "Halo TADA SWEETSANDO, saya ingin memesan:\n"
            . implode("\n", $lines)
            . "\nTotal: " . $cart['total_text']
            . "\nMetode pembayaran: " . $paymentLabels[$data['payment_method']]
            . (in_array($data['payment_method'], ['dana', 'gopay'], true)
                ? "\nNomor tujuan: " . config('sando.payment.ewallet_number')
                : '')
            . "\n\nNama: " . $data['name']
            . "\nTelepon: " . $data['phone']
            . (! empty($data['notes']) ? "\nCatatan: " . $data['notes'] : '');
        $number = preg_replace('/\D/', '', (string) config('sando.whatsapp'));
        $waUrl = $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null;

        Cart::clear();

        return redirect()->route('checkout')->with([
            'checkout_cart' => $cart,
            'checkout_confirmed' => true,
            'checkout_order' => [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'notes' => $data['notes'] ?? null,
                'payment_method' => $data['payment_method'],
                'order_code' => $order->order_code,
            ],
            'checkout_wa_url' => $waUrl,
        ]);
    }
}