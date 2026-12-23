<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Tax Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #0f172a;
            line-height: 1.45;
            margin: 0;
            padding: 24px;
        }
        .header-table, .meta-table, .items-table, .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table {
            border-bottom: 2px solid #0b0f19;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .brand-name {
            font-size: 18px;
            font-weight: 700;
            color: #0b0f19;
            margin: 0 0 4px 0;
        }
        .invoice-badge {
            text-align: right;
            vertical-align: top;
        }
        .invoice-title {
            font-size: 16px;
            font-weight: 700;
            color: #ea580c;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 0 0 4px 0;
        }
        .muted {
            color: #475569;
            font-size: 10px;
        }
        .box {
            border: 1px solid #cbd5e1;
            padding: 10px;
            vertical-align: top;
            width: 50%;
        }
        .box-title {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            font-weight: 700;
            margin: 0 0 5px 0;
        }
        .meta-table {
            margin-bottom: 16px;
        }
        .items-table {
            margin-bottom: 16px;
        }
        .items-table th {
            background-color: #0b0f19;
            color: #ffffff;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 7px 6px;
            text-align: left;
            border: 1px solid #0b0f19;
        }
        .items-table td {
            padding: 7px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .summary-wrap {
            width: 100%;
            margin-top: 8px;
        }
        .summary-table {
            width: 45%;
            margin-left: auto;
        }
        .summary-table td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
        }
        .grand-total td {
            background-color: #fff7ed;
            font-weight: 700;
            font-size: 12px;
            color: #0b0f19;
            border-color: #ea580c;
        }
        .footer {
            margin-top: 28px;
            border-top: 1px solid #cbd5e1;
            padding-top: 10px;
            font-size: 9.5px;
            color: #475569;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <p class="brand-name">{{ $store['name'] ?? 'Divya Shree Enterprises' }}</p>
                <div class="muted">
                    {{ $store['address'] ?? 'Bengaluru, Karnataka, India' }}<br>
                    State: {{ $store['state'] ?? 'Karnataka' }} | GSTIN: <strong>{{ $store['gstin'] ?? 'N/A' }}</strong><br>
                    Phone: {{ $store['phone'] ?? '' }} | Email: {{ $store['email'] ?? '' }}
                </div>
            </td>
            <td class="invoice-badge">
                <p class="invoice-title">Tax Invoice</p>
                <div><strong>Invoice No:</strong> {{ $invoice->invoice_number }}</div>
                <div><strong>Order No:</strong> {{ $order->order_number }}</div>
                <div><strong>Issued Date:</strong> {{ optional($invoice->issued_at)->format('d M Y') ?? now()->format('d M Y') }}</div>
                <div><strong>Payment:</strong> {{ $order->payment_status->label() }} (Prepaid)</div>
            </td>
        </tr>
    </table>

    @php
        $shipping = $order->shipping_address_snapshot ?? [];
        $buyerState = $shipping['state'] ?? ($store['state'] ?? 'Karnataka');
    @endphp

    <table class="meta-table">
        <tr>
            <td class="box">
                <div class="box-title">Billed &amp; Shipped To</div>
                <strong>{{ $shipping['full_name'] ?? $order->customer_name }}</strong><br>
                {{ $shipping['address_line_1'] ?? '' }}@if(!empty($shipping['address_line_2'])), {{ $shipping['address_line_2'] }}@endif<br>
                {{ $shipping['city'] ?? '' }}, {{ $buyerState }} - {{ $shipping['pincode'] ?? '' }}<br>
                Phone: {{ $shipping['phone'] ?? $order->customer_phone }}<br>
                @if($order->customer_email)
                    Email: {{ $order->customer_email }}<br>
                @endif
                @if($order->billing_gstin)
                    <strong>Buyer GSTIN:</strong> {{ $order->billing_gstin }}
                @endif
            </td>
            <td class="box">
                <div class="box-title">Supply &amp; Tax Details</div>
                <strong>Place of Supply:</strong> {{ $buyerState }}<br>
                <strong>Tax Regime:</strong> {{ $invoice->gst_type === \App\Enums\GstType::CgstSgst ? 'Intra-State (CGST + SGST)' : 'Inter-State (IGST)' }}<br>
                <strong>Gateway Order:</strong> {{ $order->latestPayment?->gateway_order_id ?? 'Razorpay Prepaid' }}<br>
                <strong>Transaction ID:</strong> {{ $order->latestPayment?->gateway_payment_id ?? 'Confirmed' }}<br>
                <strong>Paid At:</strong> {{ optional($order->latestPayment?->paid_at)->format('d M Y, h:i A') ?? 'Confirmed' }}
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th style="width: 39%;">Item Description &amp; SKU</th>
                <th class="text-center" style="width: 12%;">HSN Code</th>
                <th class="text-center" style="width: 8%;">Qty</th>
                <th class="text-right" style="width: 12%;">Unit Price</th>
                <th class="text-right" style="width: 10%;">GST %</th>
                <th class="text-right" style="width: 14%;">Total (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->product_name_snapshot }}</strong><br>
                        <span class="muted">SKU: {{ $item->product_sku_snapshot }} | Grade: {{ $item->condition_snapshot ?? 'Tested' }}</span>
                    </td>
                    <td class="text-center">{{ $item->hsn_code_snapshot ?? '85171300' }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">&#8377;{{ number_format((float) $item->unit_price_snapshot, 2) }}</td>
                    <td class="text-right">{{ number_format((float) $item->gst_rate_snapshot, 2) }}%</td>
                    <td class="text-right">&#8377;{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-wrap">
        <table class="summary-table">
            <tr>
                <td>Taxable Value</td>
                <td class="text-right">&#8377;{{ number_format((float) $invoice->taxable_amount, 2) }}</td>
            </tr>
            @if((float) $invoice->cgst_amount > 0 || (float) $invoice->sgst_amount > 0)
                <tr>
                    <td>CGST</td>
                    <td class="text-right">&#8377;{{ number_format((float) $invoice->cgst_amount, 2) }}</td>
                </tr>
                <tr>
                    <td>SGST</td>
                    <td class="text-right">&#8377;{{ number_format((float) $invoice->sgst_amount, 2) }}</td>
                </tr>
            @else
                <tr>
                    <td>IGST</td>
                    <td class="text-right">&#8377;{{ number_format((float) $invoice->igst_amount, 2) }}</td>
                </tr>
            @endif
            <tr>
                <td>Shipping Charges</td>
                <td class="text-right">
                    @if((float) $order->shipping_total > 0)
                        &#8377;{{ number_format((float) $order->shipping_total, 2) }}
                    @else
                        Free
                    @endif
                </td>
            </tr>
            <tr class="grand-total">
                <td>Grand Total (Paid)</td>
                <td class="text-right">&#8377;{{ number_format((float) $invoice->total_amount, 2) }}</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <strong>Declaration:</strong> Prices shown include applicable GST on verified hardware and genuine mobile components sold by {{ $store['name'] ?? 'Divya Shree Enterprises' }}. This is a computer-generated GST tax invoice and does not require a physical signature.
    </div>
</body>
</html>
