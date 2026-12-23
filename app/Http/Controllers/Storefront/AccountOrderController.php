<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = OrderStatus::tryFrom((string) $request->query('status', ''));

        $orders = Order::query()
            ->where('user_id', $user->id)
            ->when($statusFilter, fn ($q, OrderStatus $s) => $q->where('order_status', $s->value))
            ->with(['items', 'invoice'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('account.orders.index', [
            'orders' => $orders,
            'activeStatus' => $statusFilter,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'payments', 'invoice', 'statusLogs']);

        return view('account.orders.show', compact('order'));
    }
}
