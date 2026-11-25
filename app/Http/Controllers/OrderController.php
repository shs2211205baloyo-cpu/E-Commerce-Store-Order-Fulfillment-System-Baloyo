<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\EcommerceService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private EcommerceService $service
    ) {}

    public function index(): Response
    {
        return Inertia::render('Orders/Index', [  // sala need to optimize this query
            'orders' => Order::query()
                ->select(['id', 'customer_id', 'shipping_address', 'courier', 'order_date', 'grand_total', 'order_status'])
                ->with('customer:id,customer_name')
                ->withCount('orderItems')
                ->latest()
                ->paginate(10),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Orders/Create', [
            'customers' => Customer::query()
                ->select(['id', 'customer_name', 'customer_email'])
                ->orderBy('customer_name')
                ->get(),
            'products' => Product::with('category:id,category_name')
                ->select(['id', 'category_id', 'item_sku', 'item_name', 'unit_price', 'stock_quantity'])
                ->where('stock_quantity', '>', 0)
                ->orderBy('item_name')
                ->get(),
            'categories' => Category::query()
                ->select(['id', 'category_name'])
                ->orderBy('category_name')
                ->get(),
            'couriers' => config('shipping.couriers'),
        ]);
    }

    public function edit(string $id): Response
    {
        $order = Order::query()
            ->select(['id', 'customer_id', 'shipping_address', 'courier', 'tax_amount', 'grand_total', 'order_status'])
            ->with('orderItems:id,order_id,product_id,quantity_ordered')
            ->findOrFail($id);

        $orderProductIds = $order->orderItems->pluck('product_id');

        return Inertia::render('Orders/Edit', [
            'order' => $order,
            'customers' => Customer::query()
                ->select(['id', 'customer_name', 'customer_email'])
                ->orderBy('customer_name')
                ->get(),
            'products' => Product::with('category:id,category_name')
                ->select(['id', 'category_id', 'item_sku', 'item_name', 'unit_price', 'stock_quantity'])
                ->where('stock_quantity', '>', 0)
                ->orWhereIn('id', $orderProductIds)
                ->orderBy('item_name')
                ->get(),
            'couriers' => config('shipping.couriers'),
        ]);
    }

    public function store(
        StoreOrderRequest $request
    ): RedirectResponse {
        $this->service->createOrder($request->validated());

        return to_route('orders.index')
            ->with('success', 'Order created and stock updated successfully.');
    }

    public function update(
        UpdateOrderRequest $request,
        string $id
    ): RedirectResponse {
        $order = Order::findOrFail($id);

        $this->service->updateOrder(
            $order,
            $request->validated()
        );

        return to_route('orders.index')
            ->with('success', 'Order updated successfully.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        $this->service->deleteOrder($order);

        return to_route('orders.index')
            ->with('success', 'Order deleted successfully.');
    }
}