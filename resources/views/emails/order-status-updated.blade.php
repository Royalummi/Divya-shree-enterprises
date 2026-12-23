<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.5; padding: 20px;">
    <h2>Order Update — {{ $order->order_number }}</h2>
    <p>Hello {{ $order->customer_name }},</p>
    <p>Your order status is now: <strong>{{ $order->order_status->label() }}</strong>.</p>
    @if ($order->courier_name || $order->tracking_number)
        <p>Courier: {{ $order->courier_name }} | Tracking: {{ $order->tracking_number }}</p>
    @endif
</body>
</html>
