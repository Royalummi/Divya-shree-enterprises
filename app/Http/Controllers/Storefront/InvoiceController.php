<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
    ) {}

    public function download(Request $request, Order $order): BinaryFileResponse
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $allowedSessionOrders = $request->session()->get('checkout_order_numbers', []);
        $ownsViaGuestSession = $order->user_id === null
            && is_array($allowedSessionOrders)
            && in_array($order->order_number, $allowedSessionOrders, true);

        if (! $isAdmin && ! $ownsViaGuestSession) {
            Gate::authorize('view', $order);
        }

        abort_unless($order->isPaid(), 404, 'Invoice is available only for paid orders.');

        $invoice = $order->invoice ?? $this->invoiceService->generateForOrder($order);

        if (! Storage::disk('local')->exists($invoice->pdf_path)) {
            $order->setRelation('invoice', null);
            $invoice = $this->invoiceService->generateForOrder($order);
        }

        $response = response()->download(
            Storage::disk('local')->path($invoice->pdf_path),
            "{$invoice->invoice_number}.pdf",
            ['Content-Type' => 'application/pdf']
        );
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->addCacheControlDirective('no-cache');
        $response->headers->addCacheControlDirective('must-revalidate');

        return $response;
    }
}
