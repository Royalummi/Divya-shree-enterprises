<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderFulfillmentRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $orderStatus = OrderStatus::tryFrom((string) $request->query('order_status', ''));
        $paymentStatus = PaymentStatus::tryFrom((string) $request->query('payment_status', ''));
        $search = trim((string) $request->query('search', ''));

        $orders = Order::query()
            ->withCount('items')
            ->with('invoice')
            ->when($orderStatus, fn ($q, OrderStatus $s) => $q->where('order_status', $s->value))
            ->when($paymentStatus, fn ($q, PaymentStatus $p) => $q->where('payment_status', $p->value))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(fn ($sub) => $sub
                    ->where('order_number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderStatus' => $orderStatus,
            'paymentStatus' => $paymentStatus,
            'search' => $search,
            'orderStatuses' => OrderStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'payments', 'invoice', 'statusLogs.changedBy', 'user']);

        return view('admin.orders.show', [
            'order' => $order,
            'orderStatuses' => OrderStatus::cases(),
        ]);
    }

    public function update(UpdateOrderFulfillmentRequest $request, Order $order): RedirectResponse
    {
        $this->orderService->updateFulfillmentByAdmin($order, $request->validated(), $request->user());

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('admin_status', "Order {$order->order_number} updated.");
    }
}
