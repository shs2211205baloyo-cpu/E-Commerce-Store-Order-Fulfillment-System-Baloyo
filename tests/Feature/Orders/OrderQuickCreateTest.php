<?php

namespace Tests\Feature\Orders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrderQuickCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_be_created_from_the_order_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('orders.customers.store'), [
                'customer_name' => 'New Order Customer',
                'customer_email' => 'new-order-customer@example.test',
            ])
            ->assertRedirect(route('orders.create'))
            ->assertSessionHas('created_customer_id');

        $this->assertDatabaseHas('customers', [
            'customer_name' => 'New Order Customer',
            'customer_email' => 'new-order-customer@example.test',
        ]);
    }

    public function test_product_can_be_created_from_the_order_form(): void
    {
        $category = Category::create([
            'category_name' => 'Quick Order Category',
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('orders.products.store'), [
                'category_id' => $category->id,
                'item_name' => 'Quick Order Product',
                'unit_price' => '12.50',
                'stock_quantity' => 3,
            ])
            ->assertRedirect(route('orders.create'))
            ->assertSessionHas('created_product_id');

        $this->assertDatabaseHas('products', [
            'category_id' => $category->id,
            'item_name' => 'Quick Order Product',
            'unit_price' => '12.50',
            'stock_quantity' => 3,
        ]);

        $sku = Product::query()
            ->where('item_name', 'Quick Order Product')
            ->value('item_sku');

        $this->assertMatchesRegularExpression('/^SKU-[0-9A-HJKMNP-TV-Z]{26}$/', (string) $sku);
    }

    public function test_default_categories_are_available_on_the_order_form(): void
    {
        Category::create([
            'category_name' => 'Demo',
        ]);

        $seeder = app(CategorySeeder::class);
        $seeder->run();
        $seeder->run();

        $this->actingAs(User::factory()->create())
            ->get(route('orders.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Create')
                ->has('categories', 10)
                ->where('couriers', ['LBC', 'J&T EXPRESS', 'JRS'])
                ->where('categories.0.category_name', 'Books & Stationery')
                ->where('categories.7.category_name', 'Motorcycle Parts'));
    }

    public function test_product_text_is_sanitized_before_storage(): void
    {
        $category = Category::create([
            'category_name' => 'Sanitized Product Category',
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('orders.products.store'), [
                'category_id' => $category->id,
                'item_sku' => "<b>SAFE-001</b>\x01",
                'item_name' => '<i>Safe</i> Product',
                'unit_price' => '12.50',
                'stock_quantity' => 3,
            ])
            ->assertRedirect(route('orders.create'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'item_name' => 'Safe Product',
        ]);

        $sku = Product::query()
            ->where('item_name', 'Safe Product')
            ->value('item_sku');

        $this->assertMatchesRegularExpression('/^SKU-[0-9A-HJKMNP-TV-Z]{26}$/', (string) $sku);
    }

    public function test_guests_cannot_create_customers_or_products_from_the_order_form(): void
    {
        $this->post(route('orders.customers.store'), [])
            ->assertRedirect(route('login'));
        $this->post(route('orders.products.store'), [])
            ->assertRedirect(route('login'));
    }
}
