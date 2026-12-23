<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly EnquiryCartService $cartService,
        private readonly PricingAndTaxService $pricingService,
        private readonly InventoryDepthService $inventoryDepth,
        private readonly NotificationDispatchService $notifications,
    ) {}

    /**
     * Create a pending prepaid Razorpay order strictly from server-verified cart items and stock.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createPendingOrderFromCart(
        array $payload,
        ?User $user,
        string $guestToken,
        ?string $ipAddress = null,
    ): Order {
        return DB::transaction(function () use ($payload, $user, $guestToken, $ipAddress): Order {
            $cartItems = $this->cartService->getItems($user, $guestToken);

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty. Add at least one product before checking out.',
                ]);
            }

            // Lock products and validate availability + direct checkout eligibility
            foreach ($cartItems as $cartItem) {
                $lockedProduct = Product::query()
                    ->where('id', $cartItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedProduct || ! $lockedProduct->is_active || ! $lockedProduct->allow_direct_checkout) {
                    throw ValidationException::withMessages([
                        'cart' => "{$cartItem->product?->name} is not available for direct checkout.",
                    ]);
                }

                if ($lockedProduct->stock_quantity < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Only {$lockedProduct->stock_quantity} unit(s) of {$lockedProduct->name} currently in stock.",
                    ]);
                }
            }

            $shippingSnapshot = $this->resolveShippingSnapshot($payload, $user);
            $totals = $this->pricingService->calculateCartTotals($cartItems, (string) ($shippingSnapshot['state'] ?? ''));

            $order = new Order([
                'user_id' => $user?->id,
                'customer_name' => $shippingSnapshot['full_name'],
                'customer_phone' => $shippingSnapshot['phone'],
                'customer_email' => $payload['customer_email'] ?? $user?->email,
                'shipping_address_snapshot' => $shippingSnapshot,
                'billing_gstin' => $payload['billing_gstin'] ?? null,
                'payment_method' => PaymentMethod::Razorpay->value,
            ]);

            $order->order_number = $this->generateOrderNumber();
            $order->subtotal = $totals['subtotal'];
            $order->discount_total = 0.00;
            $order->shipping_total = $totals['shipping_total'];
            $order->gst_total = $totals['gst_total'];
            $order->grand_total = $totals['grand_total'];
            $order->payment_status = PaymentStatus::Pending;
            $order->order_status = OrderStatus::PendingPayment;
            $order->ip_address = $ipAddress;
            $order->save();

            foreach ($cartItems as $cartItem) {
                $product = $cartItem->product;
                $unitPrice = $product->effectiveUnitPriceForQuantity((int) $cartItem->quantity);
                $lineTotal = round($unitPrice * $cartItem->quantity, 2);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'product_sku_snapshot' => $product->sku,
                    'product_type_snapshot' => $product->product_type->value,
                    'hsn_code_snapshot' => $product->hsn_code ?: '8517',
                    'gst_rate_snapshot' => $product->gst_rate ?: (float) config('store.default_gst_rate', 18.00),
                    'unit_price_snapshot' => $unitPrice,
                    'quantity' => $cartItem->quantity,
                    'line_total' => $lineTotal,
                ]);
            }

            $order->statusLogs()->create([
                'changed_by_user_id' => $user?->id,
                'old_status' => null,
                'new_status' => OrderStatus::PendingPayment->value,
                'note' => 'Order initialized for Razorpay prepaid checkout.',
            ]);

            $this->inventoryDepth->reserveUnitsForOrder($order);

            return $order->load('items');
        });
    }

    /**
     * Admin order fulfillment & tracking status update.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFulfillmentByAdmin(Order $order, array $data, User $admin): Order
    {
        $updatedOrder = DB::transaction(function () use ($order, $data, $admin): Order {
            $oldStatus = $order->order_status;
            $newStatus = OrderStatus::from((string) $data['order_status']);

            $order->order_status = $newStatus;
            $order->courier_name = isset($data['courier_name']) && trim((string) $data['courier_name']) !== ''
                ? trim((string) $data['courier_name'])
                : null;
            $order->tracking_number = isset($data['tracking_number']) && trim((string) $data['tracking_number']) !== ''
                ? trim((string) $data['tracking_number'])
                : null;

            if ($newStatus === OrderStatus::Shipped && $order->shipped_at === null) {
                $order->shipped_at = now();
            }
            if ($newStatus === OrderStatus::Delivered && $order->delivered_at === null) {
                $order->delivered_at = now();
            }

            $order->save();

            $note = isset($data['status_note']) && trim((string) $data['status_note']) !== ''
                ? trim((string) $data['status_note'])
                : "Order status updated from {$oldStatus->label()} to {$newStatus->label()}.";

            if ($oldStatus !== $newStatus || ! empty($data['status_note'])) {
                $order->statusLogs()->create([
                    'changed_by_user_id' => $admin->id,
                    'old_status' => $oldStatus->value,
                    'new_status' => $newStatus->value,
                    'note' => $note,
                ]);
            }

            return $order->fresh(['items', 'payments', 'invoice', 'statusLogs.changedBy']);
        });

        $this->notifications->sendOrderStatusUpdated($updatedOrder);

        return $updatedOrder;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string|null>
     */
    private function resolveShippingSnapshot(array $payload, ?User $user): array
    {
        if (! empty($payload['address_id'])) {
            abort_unless($user !== null, 403);

            $address = Address::query()
                ->where('id', (int) $payload['address_id'])
                ->where('user_id', $user->id)
                ->first();

            if (! $address) {
                abort(403, 'Selected address does not belong to your account.');
            }

            return $address->toSnapshot();
        }

        $snapshot = [
            'label' => 'Delivery',
            'full_name' => trim((string) $payload['customer_name']),
            'phone' => EnquiryService::normalizePhone((string) $payload['customer_phone']),
            'address_line_1' => trim((string) $payload['address_line_1']),
            'address_line_2' => isset($payload['address_line_2']) && trim((string) $payload['address_line_2']) !== ''
                ? trim((string) $payload['address_line_2'])
                : null,
            'landmark' => isset($payload['landmark']) && trim((string) $payload['landmark']) !== ''
                ? trim((string) $payload['landmark'])
                : null,
            'city' => trim((string) $payload['city']),
            'state' => trim((string) $payload['state']),
            'pincode' => trim((string) $payload['pincode']),
        ];

        if ($user && ! empty($payload['save_address'])) {
            $hasExisting = $user->addresses()->exists();
            $user->addresses()->create([
                ...$snapshot,
                'label' => 'Saved',
                'is_default' => ! $hasExisting,
            ]);
        }

        return $snapshot;
    }

    private function generateOrderNumber(): string
    {
        $prefix = 'DSE-ORD-'.now()->format('Ym').'-';

        $latest = Order::query()
            ->where('order_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('order_number');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = Order::query()->where('order_number', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
