<?php

namespace App\Services;

use App\Enums\InventoryUnitStatus;
use App\Models\InventoryUnit;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class InventoryDepthService
{
    /**
     * Release expired checkout reservations so abandoned unpaid checkouts do not lock IMEI units forever.
     */
    public function releaseExpiredReservations(): int
    {
        return InventoryUnit::query()
            ->where('status', InventoryUnitStatus::Reserved->value)
            ->whereNotNull('reserved_until')
            ->where('reserved_until', '<', now())
            ->update([
                'status' => InventoryUnitStatus::Available->value,
                'order_id' => null,
                'reserved_until' => null,
            ]);
    }

    /**
     * Reserve available serialized IMEI/serial units for a pending order when tracked units exist for those products.
     */
    public function reserveUnitsForOrder(Order $order, int $holdMinutes = 15): void
    {
        $this->releaseExpiredReservations();

        $order->loadMissing('items');
        $expiresAt = now()->addMinutes($holdMinutes);
        $order->stock_reserved_until = $expiresAt;
        $order->save();

        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $units = InventoryUnit::query()
                ->where('product_id', $item->product_id)
                ->where('status', InventoryUnitStatus::Available->value)
                ->lockForUpdate()
                ->orderBy('id')
                ->take($item->quantity)
                ->get();

            foreach ($units as $unit) {
                $unit->update([
                    'order_id' => $order->id,
                    'status' => InventoryUnitStatus::Reserved->value,
                    'reserved_until' => $expiresAt,
                ]);
            }
        }
    }

    /**
     * Convert reserved/available units linked to a paid order into Sold status.
     */
    public function confirmUnitsSoldForOrder(Order $order): void
    {
        $order->loadMissing('items');

        $alreadyLinked = InventoryUnit::query()
            ->where('order_id', $order->id)
            ->where('status', InventoryUnitStatus::Reserved->value)
            ->lockForUpdate()
            ->get();

        if ($alreadyLinked->isNotEmpty()) {
            foreach ($alreadyLinked as $unit) {
                $unit->update([
                    'status' => InventoryUnitStatus::Sold->value,
                    'reserved_until' => null,
                    'sold_at' => now(),
                ]);
            }

            return;
        }

        // Fallback if payment came via webhook or direct call after reservation elapsed
        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $units = InventoryUnit::query()
                ->where('product_id', $item->product_id)
                ->where('status', InventoryUnitStatus::Available->value)
                ->lockForUpdate()
                ->orderBy('id')
                ->take($item->quantity)
                ->get();

            foreach ($units as $unit) {
                $unit->update([
                    'order_id' => $order->id,
                    'status' => InventoryUnitStatus::Sold->value,
                    'reserved_until' => null,
                    'sold_at' => now(),
                ]);
            }
        }
    }

    /**
     * Release reserved or sold units back to Available when an order is refunded or cancelled.
     */
    public function releaseUnitsForOrder(Order $order): void
    {
        InventoryUnit::query()
            ->where('order_id', $order->id)
            ->whereIn('status', [InventoryUnitStatus::Reserved->value, InventoryUnitStatus::Sold->value])
            ->update([
                'order_id' => null,
                'status' => InventoryUnitStatus::Available->value,
                'reserved_until' => null,
                'sold_at' => null,
            ]);
    }

    /**
     * Record a vendor purchase log and atomically increment product stock_quantity.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPurchase(array $data, User $admin): PurchaseLog
    {
        return DB::transaction(function () use ($data, $admin): PurchaseLog {
            $quantity = (int) $data['quantity'];
            $unitCost = round((float) $data['unit_cost'], 2);
            $totalCost = round($quantity * $unitCost, 2);

            $product = Product::query()
                ->where('id', (int) $data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $product->increment('stock_quantity', $quantity);

            return PurchaseLog::create([
                'supplier_id' => (int) $data['supplier_id'],
                'product_id' => $product->id,
                'recorded_by_user_id' => $admin->id,
                'reference_invoice_no' => ! empty($data['reference_invoice_no']) ? trim((string) $data['reference_invoice_no']) : null,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'purchased_at' => $data['purchased_at'] ?? now()->toDateString(),
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
            ]);
        });
    }

    /**
     * Low-stock active products where stock_quantity <= low_stock_threshold (safe parameterized column comparison).
     *
     * @return Collection<int, Product>
     */
    public function lowStockProducts(int $limit = 10): Collection
    {
        return Product::query()
            ->active()
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->with('brand')
            ->orderBy('stock_quantity')
            ->take($limit)
            ->get();
    }
}
