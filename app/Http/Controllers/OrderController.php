<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('storefront.orders', [
            'orders' => Order::query()
                ->where('user_id', $request->user()->getKey())
                ->withCount('items')
                ->latest('placed_at')
                ->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        return view('storefront.order', [
            'order' => $order->load(['items', 'history', 'payments']),
        ]);
    }

    /** Public confirmation page: the order number plus the email is the key. */
    public function confirmation(string $number): View
    {
        return view('storefront.confirmation', [
            'order' => Order::with('items')->where('number', $number)->firstOrFail(),
        ]);
    }
}
