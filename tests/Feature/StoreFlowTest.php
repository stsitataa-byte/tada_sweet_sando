<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_auth_pages_and_cart_render(): void
    {
        $product = Product::create([
            'name' => 'Peachy Cream',
            'slug' => 'peachy-cream',
            'description' => 'Krim dan persik.',
            'price' => 30000,
            'stock' => 2,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('JAPANESE-INSPIRED FRUIT SANDO')
            ->assertSee('TikTok(soon)')
            ->assertSee('WhatsApp (081511889523)')
            ->assertSee('Bantu sando menghindari semut')
            ->assertSee('instagram.com/somethingsweetbytada');
        $this->get(route('shop'))->assertOk()->assertSee('Peachy Cream');
<<<<<<< HEAD
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke Tada')->assertSee('name="email"', false);
=======
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke Tada')
            ->assertSee('action="'.route('login.attempt').'"', false);
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
        $this->get(route('register'))->assertOk()->assertSee('Buat akun Tada');
        $this->post(route('cart.store', $product))->assertRedirect(route('home').'#cart');
        $this->get(route('cart.index'))->assertRedirect(route('cart.show'));
    }

    public function test_original_storefront_routes_render_products_using_legacy_slugs(): void
    {
        Product::create([
            'name' => 'Sando Strawberry',
            'slug' => 'sando-strawberry',
            'description' => 'Stroberi dan krim.',
            'price' => 7000,
            'stock' => 5,
        ]);

        $this->get(route('home'))->assertOk()->assertSee('JAPANESE-INSPIRED FRUIT SANDO')->assertSee('Sando Strawberry');
        $this->get(route('shop'))->assertOk()->assertSee('Sando Strawberry');
        $this->get(route('product', 'strawberry'))->assertOk()->assertSee('Strawberry')->assertSee('ingredients');
    }

    public function test_storefront_cart_json_endpoints_use_the_server_session(): void
    {
        $product = Product::create([
            'name' => 'Grape Cream',
            'slug' => 'grape-cream',
            'description' => 'Krim dan anggur.',
            'price' => 28000,
            'stock' => 3,
        ]);

        $this->postJson(route('cart.store', $product), ['quantity' => 2])
            ->assertOk()
            ->assertJsonPath('items.0.slug', 'grape-cream')
            ->assertJsonPath('items.0.qty', 2);

        $this->getJson(route('cart.contents'))
            ->assertOk()
            ->assertJsonPath('items.0.slug', 'grape-cream')
            ->assertJsonPath('items.0.qty', 2);

        $this->patchJson(route('cart.update', $product), ['quantity' => 1])
            ->assertOk()
            ->assertJsonPath('items.0.qty', 1);
    }

<<<<<<< HEAD
    public function test_menu_cart_api_adds_updates_and_removes_items_by_size(): void
=======
    public function test_active_storefront_cart_can_be_added_updated_removed_and_rendered(): void
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
    {
        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'small',
            'qty' => 2,
        ])->assertOk()
            ->assertJsonPath('items.0.key', 'mango|small')
            ->assertJsonPath('items.0.qty', 2)
<<<<<<< HEAD
            ->assertJsonPath('items.0.unit_price', 9000)
            ->assertJsonPath('total', 18000);

        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'regular',
            'qty' => 1,
        ])->assertOk()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('items.1.key', 'mango|regular')
            ->assertJsonPath('items.1.unit_price', 13000);

        $this->patchJson(route('cart.update.key'), [
            'key' => 'mango|small',
            'qty' => 1,
        ])->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('items.0.qty', 1);

        $this->deleteJson(route('cart.remove'), [
            'key' => 'mango|regular',
        ])->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('total', 9000);
    }

    public function test_menu_cart_rejects_an_invalid_size(): void
    {
        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'jumbo',
            'qty' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('size');

        $this->assertSame([], session('tada_cart', []));
    }

    public function test_menu_cart_rejects_quantities_above_inventory_stock(): void
    {
        Product::create([
            'name' => 'Sando Mangga',
            'slug' => 'sando-mangga',
            'description' => 'Fruit sando mangga.',
            'price' => 9000,
            'stock' => 2,
        ]);

        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'small',
            'qty' => 2,
        ])->assertOk();

        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'regular',
            'qty' => 1,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Stok Mangga tersisa 2 item.');

        $this->get(route('product', 'mango'))
            ->assertOk()
            ->assertViewHas('current', fn (array $current) => $current['stock'] === 2)
            ->assertSee('pStock');
    }

    public function test_grape_menu_has_description_and_ingredients(): void
    {
        $this->get(route('product', 'grape'))
            ->assertOk()
            ->assertViewHas('current', fn (array $product) => str_contains($product['description'], 'anggur segar')
                && in_array('Anggur', $product['ingredients'], true));
    }

    public function test_menu_checkout_posts_to_the_menu_cart_handler(): void
=======
            ->assertJsonPath('total', 18000);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('KERANJANG')
            ->assertSee('Mangga')
            ->assertSee('Rp18.000');

        $this->patch(route('cart.update.key'), [
            'key' => 'mango|small',
            'qty' => 1,
        ])->assertRedirect(route('cart.show'));
        $this->assertSame(1, session('tada_cart')['mango|small']['qty']);

        $this->delete(route('cart.remove'), [
            'key' => 'mango|small',
        ])->assertRedirect(route('cart.show'));
        $this->assertSame([], session('tada_cart', []));
    }

<<<<<<< HEAD
    public function test_active_storefront_checkout_uses_the_config_cart_handler(): void
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
=======
    public function test_active_storefront_checkout_saves_order_and_clears_the_cart(): void
>>>>>>> 389d3bf56eb2bf676795f7cd5c83f38739900829
    {
        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'small',
            'qty' => 1,
        ])->assertOk();

<<<<<<< HEAD
        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('DANA')
            ->assertSee('GoPay')
            ->assertSee('081511889523')
            ->assertDontSee('name="address"', false);

        $this->post(route('checkout.store'), [
            'name' => 'Pelanggan Tamu',
            'phone' => '08123456789',
            'payment_method' => 'cash',
        ])->assertRedirect(route('checkout'))
            ->assertSessionHas('checkout_confirmed', true);

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'customer_name' => 'Pelanggan Tamu',
            'customer_phone' => '08123456789',
            'customer_address' => null,
            'payment_method' => 'cash',
            'total' => 9000,
            'order_status' => 'pending',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_name' => 'Mangga',
            'product_size' => 'Small',
            'quantity' => 1,
            'product_price' => 9000,
            'subtotal' => 9000,
        ]);
        $this->assertSame([], session('tada_cart', []));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertViewIs('checkout')
            ->assertViewHas('confirmed', true)
            ->assertDontSee('name="address"', false);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pesanan #'.$order->id)
            ->assertSee('Pelanggan Tamu')
            ->assertSee('08123456789')
            ->assertSee('Cash')
            ->assertSee('Mangga (Small)');
    }

    public function test_wallet_checkout_requires_and_stores_payment_proof_for_admin(): void
    {
        Storage::fake('local');
        $inventory = Product::create([
            'name' => 'Sando Mangga',
            'slug' => 'sando-mangga',
            'description' => 'Fruit sando mangga.',
            'price' => 9000,
            'stock' => 4,
        ]);
        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'small',
            'qty' => 1,
        ])->assertOk();

        $checkoutData = [
            'name' => 'Pelanggan DANA',
            'phone' => '08123456789',
            'payment_method' => 'dana',
        ];

        $this->from(route('checkout'))
            ->post(route('checkout.store'), $checkoutData)
            ->assertRedirect(route('checkout'))
            ->assertSessionHasErrors('payment_proof');
        $this->assertDatabaseCount('orders', 0);

        $this->from(route('checkout'))
            ->post(route('checkout.store'), [
                ...$checkoutData,
                'payment_proof' => UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\nbukti pembayaran\n"),
            ])
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('checkout_confirmed', true);

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertSame('dana', $order->payment_method);
        $this->assertNotEmpty($order->payment_proof_path);
        $this->assertSame($inventory->id, $order->items->first()->product_id);
        $this->assertDatabaseHas('products', ['id' => $inventory->id, 'stock' => 3]);
        Storage::disk('local')->assertExists($order->payment_proof_path);

        $this->get(route('admin.orders.payment-proof', $order))
            ->assertRedirect(route('login'));

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('DANA')
            ->assertSee(route('admin.orders.payment-proof', $order), false);

        $this->get(route('admin.orders.payment-proof', $order))->assertOk();

        $this->patch(route('admin.orders.update', $order), [
            'status' => 'cancelled',
            'payment_status' => 'rejected',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $inventory->id, 'stock' => 4]);
    }

    public function test_signed_in_customers_can_rate_the_website_and_each_menu(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('ratings.website'), ['rating' => 5])
            ->assertRedirect();
        $this->post(route('ratings.menu', ['slug' => 'grape']), ['rating' => 4])
            ->assertRedirect();
        $this->post(route('ratings.website'), ['rating' => 3])
            ->assertRedirect();

        $this->assertDatabaseCount('customer_ratings', 2);
        $this->assertDatabaseHas('customer_ratings', [
            'user_id' => $customer->id,
            'subject' => 'website',
            'rating' => 3,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="rating-icons"', false)
            ->assertSee('type="radio" name="rating"', false)
            ->assertViewHas('websiteRating', fn (array $rating) => $rating['average'] === 3.0
                && $rating['count'] === 1
                && $rating['user_rating'] === 3);
        $this->get(route('product', 'grape'))
            ->assertOk()
            ->assertSee('class="rating-icons"', false)
            ->assertViewHas('current', fn (array $product) => $product['rating'] === 4.0
                && $product['rating_count'] === 1
                && $product['user_rating'] === 4);
    }

    public function test_guests_cannot_submit_ratings(): void
    {
        $this->post(route('ratings.website'), ['rating' => 5])
            ->assertRedirect(route('login'));
        $this->assertDatabaseCount('customer_ratings', 0);
=======
        $this->get(route('checkout'))->assertOk()->assertSee('CHECKOUT');
        $this->post(route('checkout.store'), [
            'name' => 'Pembeli Tada',
            'phone' => '08123456789',
            'address' => 'Jl. Contoh 1',
<<<<<<< HEAD
        ])->assertOk()->assertSee('RINGKASAN PESANAN');
        $this->assertDatabaseCount('orders', 0);
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
=======
            'payment_method' => 'COD',
        ])->assertRedirect(route('checkout'));

        $order = Order::query()->firstOrFail();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'customer_name' => 'Pembeli Tada',
            'payment_method' => 'COD',
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'total' => 9000,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => null,
            'product_name' => 'Mangga (Small)',
            'quantity' => 1,
            'product_price' => 9000,
            'subtotal' => 9000,
        ]);
        $this->assertSame([], session('tada_cart', []));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Pesanan berhasil dicatat')
            ->assertSee($order->order_code);
>>>>>>> 389d3bf56eb2bf676795f7cd5c83f38739900829
    }

    public function test_customer_can_register_log_in_and_log_out(): void
    {
        $this->post('/daftar', [
            'name' => 'Pelanggan Tada',
            'email' => 'buyer@example.com',
            'password' => 'sandwich123',
            'password_confirmation' => 'sandwich123',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'email' => 'buyer@example.com',
            'is_admin' => false,
        ]);
        $this->assertAuthenticated();

        $this->post('/keluar')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/masuk', [
            'email' => 'buyer@example.com',
            'password' => 'sandwich123',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_login_page_shows_authentication_errors(): void
    {
        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => 'unknown@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email'], null, 'login');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email atau kata sandi tidak cocok.');
    }

    public function test_admin_login_redirects_to_dashboard(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'admin-password-123',
        ]);

        $this->post(route('login.attempt'), [
            'email' => $admin->email,
            'password' => 'admin-password-123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_checkout_decreases_stock_and_creates_customer_order(): void
    {
        $product = Product::create([
            'name' => 'Strawberry Cream',
            'slug' => 'strawberry-cream',
            'description' => 'Krim dan stroberi segar.',
            'price' => 28000,
            'stock' => 3,
        ]);
        $customer = User::factory()->create();

        $this->post(route('cart.store', $product), ['quantity' => 2])
            ->assertRedirect(route('home').'#cart');

        $this->actingAs($customer)
            ->post(route('cart.checkout'), [
                'customer_name' => $customer->name,
                'customer_phone' => '08123456789',
                'payment_method' => 'COD',
            ])
            ->assertRedirect(route('orders.mine'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 1]);
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'total' => 56000,
            'order_status' => 'pending',
        ]);
        $this->assertStringStartsWith('TADA-', (string) Order::query()->value('order_code'));
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'product_price' => 28000,
            'subtotal' => 56000,
        ]);
        $this->assertSame([], session('cart', []));
        $this->get(route('orders.mine'))->assertOk()->assertSee('Pesanan #1');
    }

    public function test_guest_can_checkout_without_login(): void
    {
        $product = Product::create([
            'name' => 'Guest Sando',
            'slug' => 'guest-sando',
            'description' => 'Pesanan tanpa akun.',
            'price' => 25000,
            'stock' => 2,
        ]);

        $this->post(route('cart.store', $product), ['quantity' => 1])
            ->assertRedirect(route('home').'#cart');

        $this->post(route('cart.checkout'), [
            'customer_name' => 'Pelanggan Tamu',
            'customer_phone' => '08987654321',
            'customer_address' => 'Jl. Contoh No. 10',
            'payment_method' => 'COD',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('orders', [
            'user_id' => null,
            'customer_name' => 'Pelanggan Tamu',
            'customer_phone' => '08987654321',
            'total' => 25000,
        ]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 1]);
        $this->assertGuest();
    }

    public function test_checkout_rejects_quantity_above_available_stock(): void
    {
        $product = Product::create([
            'name' => 'Choco Berry',
            'slug' => 'choco-berry',
            'description' => 'Cokelat dan beri.',
            'price' => 30000,
            'stock' => 1,
        ]);

        $this->from(route('home'))
            ->post(route('cart.store', $product), ['quantity' => 2])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('cart');

        $this->assertSame([], session('cart', []));
    }

    public function test_only_admin_can_manage_stock_cash_flow_and_order_status(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();
        $product = Product::create([
            'name' => 'Grape Milk',
            'slug' => 'grape-milk',
            'description' => 'Krim susu dan anggur.',
            'price' => 28000,
            'stock' => 4,
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_code' => 'TADA-TEST-ORDER',
            'customer_name' => $customer->name,
            'customer_phone' => '08123456789',
            'subtotal' => 56000,
            'shipping_cost' => 0,
            'total' => 56000,
            'payment_method' => 'COD',
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'product_price' => 28000,
            'subtotal' => 56000,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard admin');
        $this->get(route('admin.dashboard', ['q' => 'TADA-TEST-ORDER', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Total penjualan')
            ->assertSee('Status pembelian')
            ->assertSee('TADA-TEST-ORDER');

        $this->patch(route('admin.products.stock', $product), ['stock' => 10])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.cash-flows.store'), [
            'type' => 'expense',
            'amount' => 15000,
            'description' => 'Beli bahan',
        ])->assertSessionHasNoErrors();
        $this->patch(route('admin.orders.update', $order), [
            'status' => 'completed',
            'payment_status' => 'paid',
            'admin_note' => 'Pesanan sudah selesai.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10, 'sold_quantity' => 2]);
        $this->assertDatabaseHas('cash_flows', ['type' => 'expense', 'amount' => 15000]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'completed',
            'payment_status' => 'paid',
            'admin_note' => 'Pesanan sudah selesai.',
        ]);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Rp56.000');
    }
}
