<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'revenue' => (float) Order::whereIn('status', [Order::STATUS_PAID, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED])->sum('total'),
            'ordersCount' => Order::count(),
            'pendingCount' => Order::where('status', Order::STATUS_PENDING)->count(),
            'recentOrders' => Order::latest('placed_at')->limit(8)->get(),
            'lowStock' => ProductVariant::with('product')->where('stock', '<=', 5)->orderBy('stock')->limit(10)->get(),
            'statusCounts' => Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }
}
