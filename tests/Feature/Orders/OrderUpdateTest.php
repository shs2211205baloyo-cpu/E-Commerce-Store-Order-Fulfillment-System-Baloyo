<?php

namespace Tests\Feature\Orders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrderUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_order_routes(): void
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('orders.create'))->assertRedirect(route('login'));
        $this->get(route('orders.edit', 1))->assertRedirect(route('login'));
        $this->post(route('orders.store'))->assertRedirect(route('login'));
        $this->put(route('orders.update', 1))->assertRedirect(route('login'));
    }

    public function test_root_redirects_guests_to_login_before_showing_order_creation(): void
    {
        $this->get('/')
            ->assertRedirect(route('orders.create'));

        $this->get(route('orders.create'))
            ->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => User::factory()->create()->email,
            'password' => 'password',
        ])->assertRedirect(route('orders.create'));
    }

    public function test_order_edit_page_is_displayed_with_current_order_data(): void
    {
        [$order] = $this->createOrderWithItem();

        $this->actingAs(User::factory()->create())
            ->get(route('orders.edit', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Edit')
                ->where('order.id', $order->id)
                ->where('order.order_items.0.quantity_ordered', 2)
                ->where('couriers', ['LBC', 'J&T EXPRESS', 'JRS'])
                ->has('customers', 1)
                ->has('products', 1));
    }

    public function test_order_index_returns_item_counts_without_loading_order_items(): void
    {
        [$order] = $this->createOrderWithItem();

        $this->actingAs(User::factory()->create())
            ->get(route('orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Index')
                ->where('orders.data.0.id', $order->id)
                ->where('orders.data.0.shipping_address', $order->shipping_address)
                ->where('orders.data.0.order_items_count', 1)
                ->missing('orders.data.0.order_items'));
    }

    public function test_order_items_status_and_total_can_be_updated(): void
    {
        [$order, $product] = $this->createOrderWithItem();

        $this->actingAs(User::factory()->create())
            ->put(route('orders.update', $order), [
                'customer_id' => $order->customer_id,
                'shipping_address' => 'Updated shipping address',
                'tax_amount' => '2.00',
                'order_status' => 'processing',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity_ordered' => 3,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('orders.index'));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'shipping_address' => 'Updated shipping address',
            'tax_amount' => '2.00',
            'grand_total' => '32.00',
            'order_status' => 'processing',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity_ordered' => 3,
            'subtotal_amount' => '30.00',
        ]);
        $this->assertSame(7, $product->fresh()->stock_quantity);
    }

    public function test_shipping_address_is_sanitized_before_update(): void
    {
        [$order] = $this->createOrderWithItem();

        $this->actingAs(User::factory()->create())
            ->put(route('orders.update', $order), [
                'shipping_address' => "<b>Updated</b>\x01 shipping address",
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('orders.index'));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'shipping_address' => 'Updated shipping address',
        ]);
    }

    public function test_courier_can_be_saved_and_viewed(): void
    {
        [$order] = $this->createOrderWithItem();

        $this->actingAs(User::factory()->create())
            ->put(route('orders.update', $order), [
                'courier' => 'LBC',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('orders.index'));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'courier' => 'LBC',
        ]);

        $this->get(route('orders.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('orders.data.0.courier', 'LBC'));
    }

    public function test_only_configured_couriers_can_be_selected(): void
    {
        [$order] = $this->createOrderWithItem();

        $this->actingAs(User::factory()->create())
            ->put(route('orders.update', $order), [
                'courier' => 'DHL',
            ])
            ->assertSessionHasErrors('courier');
    }

    public function test_courier_can_be_set_when_creating_an_order(): void
    {
        [$order, $product] = $this->createOrderWithItem();

        $this->actingAs(User::factory()->create())
            ->post(route('orders.store'), [
                'customer_id' => $order->customer_id,
                'shipping_address' => 'New order shipping address',
                'courier' => 'LBC',
                'tax_amount' => '0.00',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity_ordered' => 1,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('orders.index'));

        $this->assertDatabaseHas('orders', [
            'customer_id' => $order->customer_id,
            'shipping_address' => 'New order shipping address',
            'courier' => 'LBC',
            'order_status' => 'pending',
        ]);
    }

    public function test_tax_validation_rejects_invalid_amounts(): void
    {
        [$order, $product] = $this->createOrderWithItem();

        $invalidTaxes = [
            '-1.00',
            '2.001',
            '10000000000.00',
        ];

        foreach ($invalidTaxes as $taxAmount) {
            $this->actingAs(User::factory()->create())
                ->from(route('orders.edit', $order))
                ->put(route('orders.update', $order), [
                    'customer_id' => $order->customer_id,
                    'shipping_address' => $order->shipping_address,
                    'tax_amount' => $taxAmount,
                    'order_status' => $order->order_status,
                    'items' => [
                        [
                            'product_id' => $product->id,
                            'quantity_ordered' => 2,
                        ],
                    ],
                ])
                ->assertRedirect(route('orders.edit', $order))
                ->assertSessionHasErrors('tax_amount');
        }
    }

    /**
     * @return array{Order, Product}
     */
    private function createOrderWithItem(): array
    {
        $customer = Customer::create([
            'customer_name' => 'Order Customer',
            'customer_email' => 'order-customer@example.test',
        ]);

        $category = Category::create([
            'category_name' => 'Order Category',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'item_sku' => 'ORDER-001',
            'item_name' => 'Order Product',
            'unit_price' => '10.00',
            'stock_quantity' => 8,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'shipping_address' => 'Original shipping address',
            'order_date' => now(),
            'tax_amount' => '0.00',
            'grand_total' => '20.00',
            'order_status' => 'pending',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity_ordered' => 2,
            'unit_price' => '10.00',
            'subtotal_amount' => '20.00',
        ]);

        return [$order, $product];
    }
}
