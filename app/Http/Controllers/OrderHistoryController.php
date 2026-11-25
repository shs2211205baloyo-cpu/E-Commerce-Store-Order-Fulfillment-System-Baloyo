<?php

namespace App\Http\Controllers;

use App\Models\DeletedOrderHistory;
use App\Models\Order;
use Inertia\Inertia;
use Inertia\Response;

class OrderHistoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('History/Index', [ // sala need to optimize this query
            'transactions' => Order::query()
                ->select(['id', 'customer_id', 'order_date', 'order_status', 'grand_total'])
                ->with('customer:id,customer_name')
                ->withCount('orderItems')
                ->where('order_status', 'delivered')
                ->latest('order_date')
                ->paginate(10, ['*'], 'transactions_page'),
            'deletedOrders' => DeletedOrderHistory::query()
                ->select([
                    'id',
                    'original_order_id',
                    'customer_name',
                    'order_status',
                    'grand_total',
                    'item_count',
                    'deleted_at',
                ])
                ->latest('deleted_at')
                ->paginate(10, ['*'], 'deleted_page'),
        ]);
    }
}
