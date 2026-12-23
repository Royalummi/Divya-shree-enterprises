<?php

namespace App\Services;

use App\Enums\GstType;
use App\Models\EnquiryCartItem;
use Illuminate\Support\Collection;

class PricingAndTaxService
{
    /**
     * Compute server-side subtotal, shipping, GST split (CGST+SGST vs IGST), and grand total.
     *
     * @param  Collection<int, EnquiryCartItem>  $cartItems
     * @return array{
     *     subtotal: float,
     *     shipping_total: float,
     *     taxable_amount: float,
     *     gst_total: float,
     *     cgst_amount: float,
     *     sgst_amount: float,
     *     igst_amount: float,
     *     gst_type: GstType,
     *     grand_total: float
     * }
     */
    public function calculateCartTotals(Collection $cartItems, string $destinationState = ''): array
    {
        $inclusive = (bool) config('store.gst_inclusive', true);
        $defaultRate = (float) config('store.default_gst_rate', 18.00);

        $subtotal = 0.0;
        $taxableTotal = 0.0;
        $gstTotal = 0.0;

        foreach ($cartItems as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }

            $qty = max(1, (int) $item->quantity);
            $unitPrice = $product->effectiveUnitPriceForQuantity($qty);
            $lineAmount = round($unitPrice * $qty, 2);
            $rate = (float) ($product->gst_rate ?: $defaultRate);

            if ($inclusive) {
                $lineTaxable = round($lineAmount / (1 + ($rate / 100)), 2);
                $lineGst = round($lineAmount - $lineTaxable, 2);
                $subtotal += $lineAmount;
            } else {
                $lineTaxable = $lineAmount;
                $lineGst = round($lineAmount * ($rate / 100), 2);
                $subtotal += $lineAmount;
            }

            $taxableTotal += $lineTaxable;
            $gstTotal += $lineGst;
        }

        $subtotal = round($subtotal, 2);
        $taxableTotal = round($taxableTotal, 2);
        $gstTotal = round($gstTotal, 2);

        $freeThreshold = (float) config('store.free_shipping_threshold', 2000.00);
        $flatShipping = (float) config('store.flat_shipping_fee', 99.00);
        $shippingTotal = ($subtotal > 0 && $subtotal < $freeThreshold) ? round($flatShipping, 2) : 0.0;

        $storeState = strtolower(trim((string) config('store.state', 'Karnataka')));
        $custState = strtolower(trim($destinationState));
        $isIntraState = $custState === '' || $custState === $storeState;

        $gstType = $isIntraState ? GstType::CgstSgst : GstType::Igst;

        if ($isIntraState) {
            $cgstAmount = round($gstTotal / 2, 2);
            $sgstAmount = round($gstTotal - $cgstAmount, 2);
            $igstAmount = 0.0;
        } else {
            $cgstAmount = 0.0;
            $sgstAmount = 0.0;
            $igstAmount = $gstTotal;
        }

        $grandTotal = $inclusive
            ? round($subtotal + $shippingTotal, 2)
            : round($subtotal + $gstTotal + $shippingTotal, 2);

        return [
            'subtotal' => $subtotal,
            'shipping_total' => $shippingTotal,
            'taxable_amount' => $taxableTotal,
            'gst_total' => $gstTotal,
            'cgst_amount' => $cgstAmount,
            'sgst_amount' => $sgstAmount,
            'igst_amount' => $igstAmount,
            'gst_type' => $gstType,
            'grand_total' => $grandTotal,
        ];
    }
}
