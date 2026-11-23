<?php
namespace App\Http\Controllers;

use App\Support\Cart;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    /** GET /cart */
    public function show()
    {
        return view('shop.cart', ['cart' => Cart::summary()]);
    }

    /** POST /cart/add (server-side cart API) */
    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', Rule::in(array_keys(Cart::products()))],
            'size' => ['required', 'string', Rule::in(array_keys(Cart::SIZES))],
            'qty'  => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Cart::product($data['slug']);

        if (! $product || ! ($product['available'] ?? true) || Cart::priceFor($product, $data['size']) === null) {
            return response()->json(['message' => 'Produk ini sedang tidak tersedia.'], 422);
        }

        Cart::add($data['slug'], $data['size'], (int) $data['qty']);

        return response()->json(Cart::summary());
    }

    /** PATCH /cart/update */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:255'],
            'qty' => ['required', 'integer', 'min:0', 'max:99'],
        ]);
        $cart = Cart::raw();
        if (! isset($cart[$data['key']])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Produk tidak ditemukan di keranjang.'], 404);
            }
            return redirect()->route('cart.show')->withErrors(['cart' => 'Produk tidak ditemukan di keranjang.']);
        }

        Cart::setQty($data['key'], (int) $data['qty']);
        if ($request->expectsJson()) {
            return response()->json(Cart::summary());
        }
        return redirect()->route('cart.show')->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);
        $quantity = (int) $data['quantity'];
        $cart = $request->session()->get('cart', []);

        if ($quantity > $product->stock) {
            return response()->json(['message' => 'Stok tidak mencukupi.'], 422);
        }

        if ($quantity === 0) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = $quantity;
        }

        $request->session()->put('cart', $cart);
        return response()->json($this->databaseCartPayload($request));
    }

    /** DELETE /cart/remove */
    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:255'],
        ]);
        $cart = Cart::raw();
        if (! isset($cart[$data['key']])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Produk tidak ditemukan di keranjang.'], 404);
            }
            return redirect()->route('cart.show')->withErrors(['cart' => 'Produk tidak ditemukan di keranjang.']);
        }

        Cart::remove($data['key']);
        if ($request->expectsJson()) {
            return response()->json(Cart::summary());
        }
        return redirect()->route('cart.show')->with('success', 'Produk dihapus dari keranjang.');
    }

    public function index(Request $request)
    {
        return redirect()->route('cart.show');
    }

    public function contents(Request $request): JsonResponse
    {
        return response()->json($this->databaseCartPayload($request));
    }

    public function store(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);
        $quantity = (int) ($data['quantity'] ?? 1);

        if (! $this->isAvailable($product) || $quantity > $product->stock) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Stok tidak mencukupi.'], 422);
            }
            return redirect()->route('home')
                ->withErrors(['cart' => 'Stok tidak mencukupi.']);
        }

        $cart = $request->session()->get('cart', []);
        $next = (int) ($cart[$product->id] ?? 0) + $quantity;
        if ($next > $product->stock) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Stok tidak mencukupi.'], 422);
            }
            return redirect()->route('home')
                ->withErrors(['cart' => 'Stok tidak mencukupi.']);
        }

        $cart[$product->id] = $next;
        $request->session()->put('cart', $cart);

        if ($request->expectsJson()) {
            return response()->json($this->databaseCartPayload($request));
        }
        return redirect()->to(route('home').'#cart');
    }

    public function destroy(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        if ($request->expectsJson()) {
            return response()->json($this->databaseCartPayload($request));
        }
        return back()->with('success', 'Produk dihapus dari keranjang.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $checkout = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', 'in:COD,QRIS'],
        ], [
            'customer_phone.required' => 'Nomor telepon wajib diisi untuk pesanan.',
            'customer_phone.max' => 'Nomor telepon maksimal 30 karakter.',
            'customer_address.max' => 'Alamat maksimal 2000 karakter.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);
        $cart = $request->session()->get('cart', []);

        if ($cart === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Keranjang masih kosong.']);
        }

        $order = DB::transaction(function () use ($cart, $request, $checkout) {
            $products = Product::query()
                ->whereIn('id', array_keys($cart))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($cart)) {
                throw ValidationException::withMessages([
                    'cart' => 'Ada produk yang sudah tidak tersedia. Perbarui keranjang Anda.',
                ]);
            }

            $total = 0;
            foreach ($cart as $productId => $quantity) {
                $product = $products->get($productId);
                if (! $this->isAvailable($product) || $quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$product->name} tidak mencukupi. Perbarui jumlah di keranjang.",
                    ]);
                }
                $total += $product->price * $quantity;
            }

            $order = Order::create([
                'user_id' => $request->user()?->id,
                'order_code' => 'TADA-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'customer_name' => $checkout['customer_name'],
                'customer_email' => $request->user()?->email,
                'customer_phone' => $checkout['customer_phone'],
                'customer_address' => $checkout['customer_address'] ?? null,
                'subtotal' => $total,
                'shipping_cost' => 0,
                'total' => $total,
                'payment_method' => $checkout['payment_method'],
                'payment_status' => 'pending',
                'order_status' => 'pending',
            ]);

            foreach ($cart as $productId => $quantity) {
                $product = $products->get($productId);
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'product_price' => $product->price,
                    'subtotal' => $product->price * $quantity,
                ]);
                $product->decrement('stock', $quantity);
            }

            return $order;
        });

        $request->session()->forget('cart');

        if (! $request->user()) {
            return redirect()->route('home')->with('success', "Pesanan #{$order->id} berhasil dibuat.");
        }

        return redirect()->route('orders.mine')->with('success', "Pesanan #{$order->id} berhasil dibuat.");
    }

    private function cartItems(Request $request): array
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::query()
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        $items = collect($cart)->map(function (int $quantity, int|string $id) use ($products) {
            $product = $products->get($id);

            return $product ? [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => (int) $product->price * $quantity,
            ] : null;
        })->filter()->values();

        $total = $items->sum('subtotal');

        return compact('items', 'total');
    }

    private function databaseCartPayload(Request $request): array
    {
        $cart = $this->cartItems($request);
        $items = $cart['items']->map(function (array $item): array {
            return [
                'slug' => $item['product']->slug,
                'qty' => $item['quantity'],
                'name' => $item['product']->name,
                'price' => (int) $item['product']->price,
                'subtotal' => $item['subtotal'],
                'image' => $item['product']->image ?? null,
            ];
        })->all();

        return [
            'items' => $items,
            'count' => collect($items)->sum('qty'),
            'total' => $cart['total'],
        ];
    }

    private function isAvailable(Product $product): bool
    {
        return (bool) ($product->getAttribute('is_active') ?? true);
    }
}
