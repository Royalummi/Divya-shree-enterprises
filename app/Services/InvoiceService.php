<?php

namespace App\Services;

use App\Enums\GstType;
use App\Models\Invoice;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    public function generateForOrder(Order $order): Invoice
    {
        return DB::transaction(function () use ($order): Invoice {
            $existing = Invoice::where('order_id', $order->id)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            $order->loadMissing('items');

            $inclusive = (bool) config('store.gst_inclusive', true);
            $storeState = strtolower(trim((string) config('store.state', 'Karnataka')));
            $custState = strtolower(trim((string) ($order->shipping_address_snapshot['state'] ?? '')));
            $isIntraState = $custState === '' || $custState === $storeState;
            $gstType = $isIntraState ? GstType::CgstSgst : GstType::Igst;

            $gstTotal = (float) $order->gst_total;
            $taxableAmount = $inclusive
                ? round((float) $order->subtotal - $gstTotal, 2)
                : round((float) $order->subtotal, 2);

            if ($isIntraState) {
                $cgstAmount = round($gstTotal / 2, 2);
                $sgstAmount = round($gstTotal - $cgstAmount, 2);
                $igstAmount = 0.0;
            } else {
                $cgstAmount = 0.0;
                $sgstAmount = 0.0;
                $igstAmount = $gstTotal;
            }

            $invoiceNumber = $this->generateInvoiceNumber();
            $pdfPath = "invoices/{$invoiceNumber}.pdf";

            $invoice = new Invoice([
                'invoice_number' => $invoiceNumber,
                'order_id' => $order->id,
                'gst_type' => $gstType->value,
                'taxable_amount' => $taxableAmount,
                'cgst_amount' => $cgstAmount,
                'sgst_amount' => $sgstAmount,
                'igst_amount' => $igstAmount,
                'total_amount' => (float) $order->grand_total,
                'pdf_path' => $pdfPath,
                'issued_at' => now(),
            ]);
            $invoice->save();

            $pdf = Pdf::loadView('invoices.gst-invoice', [
                'order' => $order,
                'invoice' => $invoice,
                'store' => config('store'),
            ]);

            Storage::disk('local')->put($pdfPath, $pdf->output());

            return $invoice;
        });
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'DSE-INV-'.now()->format('Y').'-';

        $latest = Invoice::query()
            ->where('invoice_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('invoice_number');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = Invoice::query()->where('invoice_number', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
