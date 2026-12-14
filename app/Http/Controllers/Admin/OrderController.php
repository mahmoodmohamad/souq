<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.orders.index', [
            'orders' => Order::withCount('items')
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
                ->when($request->filled('q'), fn ($query) => $query->where(fn ($inner) => $inner
                    ->where('number', 'like', '%'.$request->query('q').'%')
                    ->orWhere('email', 'like', '%'.$request->query('q').'%')))
                ->latest('placed_at')
                ->paginate(20)
                ->withQueryString(),
            'statusCounts' => Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'history', 'payments', 'shippingZone']),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, OrderStatusService $statuses): RedirectResponse
    {
        $statuses->transition($order, $request->string('status')->toString(), $request->user(), $request->input('note'));

        return back()->with('status', __('souq.messages.saved'));
    }
}
