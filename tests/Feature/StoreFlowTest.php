<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->get(route('home'))->assertOk()->assertSee('JAPANESE-INSPIRED FRUIT SANDO');
        $this->get(route('shop'))->assertOk()->assertSee('Peachy Cream');
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke Tada')
            ->assertSee('action="'.route('login.attempt').'"', false);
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

    public function test_active_storefront_cart_can_be_added_updated_removed_and_rendered(): void
    {
        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'small',
            'qty' => 2,
        ])->assertOk()
            ->assertJsonPath('items.0.key', 'mango|small')
            ->assertJsonPath('items.0.qty', 2)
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

    public function test_active_storefront_checkout_saves_order_and_clears_the_cart(): void
    {
        $this->postJson(route('cart.add'), [
            'slug' => 'mango',
            'size' => 'small',
            'qty' => 1,
        ])->assertOk();

        $this->get(route('checkout'))->assertOk()->assertSee('CHECKOUT');
        $this->post(route('checkout.store'), [
            'name' => 'Pembeli Tada',
            'phone' => '08123456789',
            'address' => 'Jl. Contoh 1',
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

        $this->patch(route('admin.products.stock', $product), ['stock' => 10])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.cash-flows.store'), [
            'type' => 'expense',
            'amount' => 15000,
            'description' => 'Beli bahan',
        ])->assertSessionHasNoErrors();
        $this->patch(route('admin.orders.update', $order), [
            'status' => 'completed',
            'admin_note' => 'Pesanan sudah selesai.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10, 'sold_quantity' => 2]);
        $this->assertDatabaseHas('cash_flows', ['type' => 'expense', 'amount' => 15000]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'completed',
            'admin_note' => 'Pesanan sudah selesai.',
        ]);
    }
}
