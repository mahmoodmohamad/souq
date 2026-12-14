<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = Order::where('user_id', $request->user()->getKey())
            ->with('items')
            ->latest('placed_at')
            ->paginate(15);

        return response()->json([
            'data' => collect($orders->items())->map(fn (Order $order) => ApiPresenter::order($order))->all(),
            'meta' => ['current_page' => $orders->currentPage(), 'total' => $orders->total()],
        ]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return response()->json(['data' => ApiPresenter::order($order->load('items'))]);
    }
}
