<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayService
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly EnquiryCartService $cartService,
        private readonly InventoryDepthService $inventoryDepth,
        private readonly NotificationDispatchService $notifications,
    ) {}

    public function createGatewayOrder(Order $order): Payment
    {
        $existing = $order->payments()
            ->where('gateway', 'razorpay')
            ->where('status', 'created')
            ->first();

        if ($existing) {
            return $existing;
        }

        $key = (string) config('services.razorpay.key');
        $secret = (string) config('services.razorpay.secret');

        if ($key === '' || $secret === '') {
            throw new RuntimeException('Razorpay credentials are not configured.');
        }

        $amountInPaise = (int) round((float) $order->grand_total * 100);

        $response = Http::withBasicAuth($key, $secret)
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => $order->order_number,
                'notes' => [
                    'order_number' => $order->order_number,
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Unable to create Razorpay order: '.$response->body());
        }

        $data = $response->json();

        return Payment::create([
            'order_id' => $order->id,
            'gateway' => 'razorpay',
            'gateway_order_id' => (string) ($data['id'] ?? ''),
            'amount' => $order->grand_total,
            'currency' => 'INR',
            'status' => 'created',
        ]);
    }

    public function verifyCheckoutSignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        $secret = (string) config('services.razorpay.secret');
        if ($secret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $razorpayOrderId.'|'.$razorpayPaymentId, $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $rawPayload, string $signatureHeader): bool
    {
        $webhookSecret = (string) config('services.razorpay.webhook_secret');
        if ($webhookSecret === '' || $signatureHeader === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawPayload, $webhookSecret);

        return hash_equals($expected, $signatureHeader);
    }

    /**
     * Atomically confirm payment, decrement stock using row locks, clear cart, and generate GST invoice.
     */
    public function markOrderPaid(
        Order $order,
        string $gatewayOrderId,
        string $gatewayPaymentId,
        ?string $signature = null,
        ?string $method = null,
        ?string $guestCartToken = null,
    ): Order {
        $alreadyFinalized = false;

        $paidOrder = DB::transaction(function () use ($order, $gatewayOrderId, $gatewayPaymentId, $signature, $method, $guestCartToken, &$alreadyFinalized): Order {
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if (
                in_array($lockedOrder->payment_status, [PaymentStatus::Paid, PaymentStatus::Refunded], true)
                || $lockedOrder->order_status === OrderStatus::Cancelled
            ) {
                $alreadyFinalized = true;

                return $lockedOrder->load(['items', 'payments', 'invoice']);
            }

            $duplicatePayment = Payment::query()
                ->where('gateway_payment_id', $gatewayPaymentId)
                ->where('status', 'captured')
                ->exists();

            if ($duplicatePayment) {
                $alreadyFinalized = true;

                return $lockedOrder->load(['items', 'payments', 'invoice']);
            }

            // Lock and decrement stock atomically
            foreach ($lockedOrder->items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $updated = Product::query()
                    ->where('id', $item->product_id)
                    ->where('stock_quantity', '>=', $item->quantity)
                    ->decrement('stock_quantity', $item->quantity);

                if ($updated === 0) {
                    throw new RuntimeException("Insufficient stock for {$item->product_name_snapshot} during payment capture.");
                }
            }

            $payment = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->where('gateway_order_id', $gatewayOrderId)
                ->lockForUpdate()
                ->first();

            if ($payment) {
                $payment->update([
                    'gateway_payment_id' => $gatewayPaymentId,
                    'gateway_signature' => $signature,
                    'status' => 'captured',
                    'method' => $method ?? 'razorpay',
                    'paid_at' => now(),
                ]);
            } else {
                Payment::create([
                    'order_id' => $lockedOrder->id,
                    'gateway' => 'razorpay',
                    'gateway_order_id' => $gatewayOrderId,
                    'gateway_payment_id' => $gatewayPaymentId,
                    'gateway_signature' => $signature,
                    'amount' => $lockedOrder->grand_total,
                    'currency' => 'INR',
                    'status' => 'captured',
                    'method' => $method ?? 'razorpay',
                    'paid_at' => now(),
                ]);
            }

            $oldStatus = $lockedOrder->order_status;
            $lockedOrder->payment_status = PaymentStatus::Paid;
            $lockedOrder->order_status = OrderStatus::Confirmed;
            $lockedOrder->save();

            $lockedOrder->statusLogs()->create([
                'changed_by_user_id' => $lockedOrder->user_id,
                'old_status' => $oldStatus->value,
                'new_status' => OrderStatus::Confirmed->value,
                'note' => "Payment captured via Razorpay ({$gatewayPaymentId}).",
            ]);

            if ($lockedOrder->user) {
                $this->cartService->clear($lockedOrder->user, '');
            } elseif ($guestCartToken !== null && $guestCartToken !== '') {
                $this->cartService->clear(null, $guestCartToken);
            }

            $this->inventoryDepth->confirmUnitsSoldForOrder($lockedOrder);
            $this->invoiceService->generateForOrder($lockedOrder);

            return $lockedOrder->fresh(['items', 'payments', 'invoice']);
        });

        if (! $alreadyFinalized) {
            $this->notifications->sendOrderConfirmed($paidOrder);
        }

        return $paidOrder;
    }

    public function markPaymentFailed(Order $order, string $gatewayOrderId, ?string $reason = null): void
    {
        DB::transaction(function () use ($order, $gatewayOrderId, $reason): void {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();
            if (! $lockedOrder || $lockedOrder->payment_status === PaymentStatus::Paid) {
                return;
            }

            Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->where('gateway_order_id', $gatewayOrderId)
                ->update([
                    'status' => 'failed',
                    'failure_reason' => $reason !== null ? mb_substr($reason, 0, 250) : 'Payment failed',
                ]);

            $lockedOrder->payment_status = PaymentStatus::Failed;
            $lockedOrder->save();
        });
    }

    public function markPaymentRefunded(Order $order, string $gatewayPaymentId, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $gatewayPaymentId, $note): void {
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->with('items')
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || $lockedOrder->payment_status === PaymentStatus::Refunded) {
                return;
            }

            Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->where(fn ($q) => $q->where('gateway_payment_id', $gatewayPaymentId)->orWhere('status', 'captured'))
                ->update([
                    'status' => 'refunded',
                ]);

            // Restore inventory only if order had already been paid/confirmed and is not already cancelled
            if ($lockedOrder->payment_status === PaymentStatus::Paid && $lockedOrder->order_status !== OrderStatus::Cancelled) {
                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id) {
                        Product::query()
                            ->where('id', $item->product_id)
                            ->increment('stock_quantity', $item->quantity);
                    }
                }
            }

            $oldStatus = $lockedOrder->order_status;
            $lockedOrder->payment_status = PaymentStatus::Refunded;
            $lockedOrder->order_status = OrderStatus::Cancelled;
            $lockedOrder->save();

            $this->inventoryDepth->releaseUnitsForOrder($lockedOrder);

            $lockedOrder->statusLogs()->create([
                'changed_by_user_id' => null,
                'old_status' => $oldStatus->value,
                'new_status' => OrderStatus::Cancelled->value,
                'note' => $note ?: "Payment refunded via Razorpay webhook ({$gatewayPaymentId}).",
            ]);
        });
    }
}
