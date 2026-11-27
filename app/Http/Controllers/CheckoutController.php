<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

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
            'cart'      => $order ? null : Cart::summary(),
            'confirmed' => $order !== null,
            'order'     => $order,
            'waUrl'     => $order ? $this->whatsappUrl($order) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cart = Cart::summary();

        if (empty($cart['items'])) {
            return redirect()->route('shop')->with('notice', 'Keranjang masih kosong.');
        }

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'phone'          => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'address'        => ['nullable', 'string', 'max:500'],
            'notes'          => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cash,dana,gopay'],
            'payment_proof'  => [
                'exclude_if:payment_method,cash',
                'required_if:payment_method,dana,gopay',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ], [
            'phone.regex'               => 'Nomor telepon hanya boleh berisi angka (8-20 digit).',
            'payment_method.required'   => 'Pilih metode pembayaran.',
            'payment_method.in'         => 'Metode pembayaran tidak valid.',
            'payment_proof.required_if' => 'Unggah bukti transfer untuk pembayaran DANA atau GoPay.',
            'payment_proof.mimes'       => 'Bukti pembayaran harus berupa JPG, PNG, WebP, atau PDF.',
            'payment_proof.max'         => 'Ukuran bukti pembayaran maksimal 5 MB.',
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

                $order = Order::query()->create([
                    'user_id'            => $user?->id,
                    'order_code'         => 'TADA-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                    'customer_name'      => $data['name'],
                    'customer_email'     => $user?->email,
                    'customer_phone'     => $data['phone'],
                    'customer_address'   => $data['address'] ?? null,
                    'notes'              => $data['notes'] ?? null,
                    'subtotal'           => $cart['total'],
                    'shipping_cost'      => 0,
                    'total'              => $cart['total'],
                    'payment_method'     => $data['payment_method'],
                    'payment_status'     => 'pending',
                    'payment_proof_path' => $proofPath,
                    'order_status'       => 'pending',
                ]);

                foreach ($cart['items'] as $item) {
                    $order->items()->create([
                        'product_id'    => $inventoryProducts[$item['slug']] ?? null,
                        'product_name'  => $item['name'].' ('.$item['size_label'].')',
                        'product_size'  => $item['size_label'],
                        'quantity'      => $item['qty'],
                        'product_price' => $item['unit_price'],
                        'subtotal'      => $item['subtotal'],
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

        $paymentLabels = [
            'cash'  => 'Cash',
            'dana'  => 'DANA',
            'gopay' => 'GoPay',
            'COD'   => 'COD',
        ];
        $paymentLabel = $paymentLabels[$order->payment_method] ?? (string) $order->payment_method;

        $lines = $order->items->map(fn ($item) => sprintf(
            '- %s x%d = %s',
            $item->product_name,
            $item->quantity,
            Cart::money((int) $item->subtotal)
        ));

        $message = "Halo TADA SWEETSANDO, saya ingin mengonfirmasi pesanan {$order->order_code}:\n"
            . $lines->implode("\n")
            . "\nTotal: " . Cart::money((int) $order->total)
            . "\nMetode pembayaran: " . $paymentLabel
            . (in_array($order->payment_method, ['dana', 'gopay'], true)
                ? "\nNomor tujuan: " . config('sando.payment.ewallet_number')
                : '')
            . "\n\nNama: " . $order->customer_name
            . "\nTelepon: " . $order->customer_phone
            . ($order->customer_address ? "\nAlamat: " . $order->customer_address : '')
            . ($order->notes ? "\nCatatan: " . $order->notes : '');

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }
}