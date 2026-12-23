<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\TrackOrderRequest;
use App\Models\Order;
use Illuminate\View\View;

class TrackOrderController extends Controller
{
    public function create(): View
    {
        return view('storefront.track-order', [
            'order' => null,
            'searched' => false,
        ]);
    }

    public function lookup(TrackOrderRequest $request): View
    {
        $validated = $request->validated();

        $order = Order::query()
            ->where('order_number', $validated['order_number'])
            ->where('customer_phone', $validated['customer_phone'])
            ->with(['items', 'invoice', 'statusLogs'])
            ->first();

        if ($order && $order->user_id === null) {
            $allowed = $request->session()->get('checkout_order_numbers', []);
            if (! is_array($allowed) || ! in_array($order->order_number, $allowed, true)) {
                $request->session()->push('checkout_order_numbers', $order->order_number);
            }
        }

        return view('storefront.track-order', [
            'order' => $order,
            'searched' => true,
        ]);
    }
}
