<?php
namespace App\Http\Controllers;

use App\Support\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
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
<<<<<<< HEAD
            'slug' => ['required', 'string', 'max:255'],
            'size' => ['required', 'string', 'in:small,regular'],
=======
            'slug' => ['required', 'string', Rule::in(array_keys(Cart::products()))],
            'size' => ['required', 'string', Rule::in(array_keys(Cart::SIZES))],
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
            'qty'  => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Cart::product($data['slug']);

<<<<<<< HEAD
        if (! $product || empty($product['available']) || Cart::priceFor($product, $data['size']) === null) {
            return response()->json(['message' => 'Produk ini sedang tidak tersedia.'], 422);
        }

        $key = Cart::key($data['slug'], $data['size']);
        $cart = Cart::raw();
        $current = 0;
        foreach ($cart as $row) {
            if (($row['slug'] ?? null) === $data['slug']) {
                $current += (int) ($row['qty'] ?? 0);
            }
        }

        $stockSlug = $product['inventory_slug'] ?? null;
        $inventory = $stockSlug ? Product::query()->where('slug', $stockSlug)->first() : null;
        $requestedTotal = $current + (int) $data['qty'];
        if ($inventory && ! $inventory->is_active) {
            return response()->json(['message' => 'Produk '.$product['name'].' sedang tidak tersedia.'], 422);
        }
        if ($inventory && $requestedTotal > $inventory->stock) {
            return response()->json(['message' => 'Stok '.$product['name'].' tersisa '.$inventory->stock.' item.'], 422);
        }
        if ($requestedTotal > 99) {
            return response()->json(['message' => 'Jumlah maksimal untuk satu menu adalah 99.'], 422);
        }

        Cart::add($data['slug'], $data['size'], (int) $data['qty']);

        return response()->json($this->cartPayload());
=======
        if (! $product || ! ($product['available'] ?? true) || Cart::priceFor($product, $data['size']) === null) {
            return response()->json(['message' => 'Produk ini sedang tidak tersedia.'], 422);
        }

        Cart::add($data['slug'], $data['size'], (int) $data['qty']);

        return response()->json(Cart::summary());
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
    }

    /** PATCH /cart/update */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
<<<<<<< HEAD
        if ($request->has('key')) {
            $data = $request->validate([
                'key' => ['required', 'string', 'max:300'],
                'qty' => ['required', 'integer', 'min:0', 'max:99'],
            ]);

            if (! array_key_exists($data['key'], Cart::raw())) {
                return response()->json(['message' => 'Produk tidak ditemukan di keranjang.'], 404);
            }

            $row = Cart::raw()[$data['key']];
            $product = Cart::product($row['slug'] ?? '');
            $stockSlug = $product['inventory_slug'] ?? null;
            $inventory = $stockSlug ? Product::query()->where('slug', $stockSlug)->first() : null;
            $requestedTotal = 0;
            foreach (Cart::raw() as $key => $cartRow) {
                if (($cartRow['slug'] ?? null) === ($row['slug'] ?? null)) {
                    $requestedTotal += $key === $data['key']
                        ? (int) $data['qty']
                        : (int) ($cartRow['qty'] ?? 0);
                }
            }
            if ($inventory && ! $inventory->is_active) {
                return response()->json(['message' => 'Produk '.$product['name'].' sedang tidak tersedia.'], 422);
            }
            if ($inventory && $requestedTotal > $inventory->stock) {
                return response()->json(['message' => 'Stok '.$product['name'].' tersisa '.$inventory->stock.' item.'], 422);
            }

            Cart::setQty($data['key'], (int) $data['qty']);

            return response()->json($this->cartPayload());
        }

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);
        $qty = (int) $data['quantity'];

        if ($request->route('product')) {
            $routeProduct = $request->route('product');
            $product = $routeProduct instanceof Product
                ? $routeProduct
                : Product::find($routeProduct);
            if (! $product) {
                return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
            }
            $productId = $product->id;
        } else {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }

        if ($qty > $product->stock) {
            return response()->json(['message' => 'Stok tidak mencukupi.'], 422);
        }

        $cart = $request->session()->get('cart', []);
        if ($qty <= 0) {
            unset($cart[$productId]);
=======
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
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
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
<<<<<<< HEAD
            'key' => ['required', 'string', 'max:300'],
        ]);

        if (array_key_exists($data['key'], Cart::raw())) {
            Cart::remove($data['key']);
        }

        return response()->json($this->cartPayload());
=======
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
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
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
            'customer_name.required' => 'Nama wajib diisi untuk pesanan.',
            'customer_name.max' => 'Nama maksimal 120 karakter.',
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

            $user = $request->user();
            $order = Order::create([
                'user_id' => $user?->id,
                'order_code' => 'TADA-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'customer_name' => $checkout['customer_name'],
                'customer_email' => $user?->email,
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

        if ($request->user()) {
            return redirect()->route('orders.mine')->with('success', "Pesanan #{$order->id} berhasil dibuat.");
        }

        return redirect()->route('home')->with('success', "Pesanan #{$order->id} berhasil dibuat. Terima kasih!");
    }

<<<<<<< HEAD
    private function cartPayload(): array
    {
        return Cart::summary();
    }

    private function databaseCartPayload(Request $request): array
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::query()
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        $items = collect($cart)
            ->map(function (int $quantity, int|string $id) use ($products): ?array {
                $product = $products->get($id);

                return $product ? [
                    'slug' => $product->slug,
                    'qty' => $quantity,
                    'name' => $product->name,
                    'price' => (int) $product->price,
                    'subtotal' => (int) $product->price * $quantity,
                    'image' => $product->image ?? null,
                ] : null;
            })
            ->filter()
            ->values()
            ->all();

        return [
            'items' => $items,
            'count' => collect($items)->sum('qty'),
            'total' => collect($items)->sum('subtotal'),
        ];
    }

=======
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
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
