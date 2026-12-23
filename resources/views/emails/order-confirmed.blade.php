<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.5; padding: 20px;">
    <h2>Order Confirmed — {{ $order->order_number }}</h2>
    <p>Hello {{ $order->customer_name }},</p>
    <p>Thank you for your prepaid order with Divya Shree Enterprises. Your Razorpay payment of <strong>INR {{ number_format((float) $order->grand_total, 2) }}</strong> has been verified.</p>
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item->product_name_snapshot }} &times; {{ $item->quantity }} — INR {{ number_format((float) $item->line_total, 2) }}</li>
        @endforeach
    </ul>
    <p>Track your order and download your GST invoice anytime using your Order Number and Mobile Number.</p>
</body>
</html>
