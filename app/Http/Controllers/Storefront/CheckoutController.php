<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutRequest;
use App\Http\Requests\Storefront\RazorpayVerifyRequest;
use App\Models\EnquiryCartItem;
use App\Models\Order;
use App\Services\EnquiryCartService;
use App\Services\OrderService;
use App\Services\PricingAndTaxService;
use App\Services\RazorpayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly EnquiryCartService $cartService,
        private readonly PricingAndTaxService $pricingService,
        private readonly OrderService $orderService,
        private readonly RazorpayService $razorpayService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $guestToken = $user ? '' : $this->cartService->resolveGuestToken($request->session(), createIfMissing: false);
        $items = $this->cartService->getItems($user, $guestToken);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('cart_status', 'Add items to your cart before checking out.');
        }

        $addresses = $user ? $user->addresses()->get() : collect();
        $defaultState = (string) ($addresses->firstWhere('is_default', true)?->state ?? config('store.state', 'Karnataka'));
        $totals = $this->pricingService->calculateCartTotals($items, $defaultState);

        $stockIssues = $items->filter(function (EnquiryCartItem $item): bool {
            $product = $item->product;

            return ! $product || ! $product->allow_direct_checkout || $product->stock_quantity < $item->quantity;
        });

        return view('storefront.checkout.index', [
            'items' => $items,
            'addresses' => $addresses,
            'totals' => $totals,
            'stockIssues' => $stockIssues,
        ]);
    }

    public function placeOrder(CheckoutRequest $request): RedirectResponse
    {
        $user = $request->user();
        $guestToken = $user ? '' : $this->cartService->resolveGuestToken($request->session(), createIfMissing: false);

        $order = $this->orderService->createPendingOrderFromCart(
            payload: $request->validated(),
            user: $user,
            guestToken: $guestToken,
            ipAddress: $request->ip(),
        );

        $request->session()->push('checkout_order_numbers', $order->order_number);

        return redirect()->route('checkout.payment', $order->order_number);
    }

    public function payment(Request $request, string $orderNumber): View|RedirectResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['items', 'payments'])
            ->firstOrFail();

        $this->authorizeOrderSessionOrUser($request, $order);

        if ($order->isPaid()) {
            return redirect()->route('checkout.confirmation', $order->order_number);
        }

        $gatewayError = null;
        $payment = null;

        try {
            $payment = $this->razorpayService->createGatewayOrder($order);
        } catch (Throwable $e) {
            report($e);
            $gatewayError = 'Unable to initialize Razorpay gateway right now. Please verify Razorpay API keys or try again.';
        }

        return view('storefront.checkout.payment', [
            'order' => $order,
            'payment' => $payment,
            'gatewayError' => $gatewayError,
            'razorpayKey' => config('services.razorpay.key'),
        ]);
    }

    public function verifyRazorpay(RazorpayVerifyRequest $request, string $orderNumber): RedirectResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with('payments')
            ->firstOrFail();

        $this->authorizeOrderSessionOrUser($request, $order);

        $validated = $request->validated();

        $belongsToOrder = $order->payments()
            ->where('gateway', 'razorpay')
            ->where('gateway_order_id', $validated['razorpay_order_id'])
            ->exists();

        if (! $belongsToOrder) {
            return back()->with('checkout_error', 'Payment order reference mismatch.');
        }

        $signatureValid = $this->razorpayService->verifyCheckoutSignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature'],
        );

        if (! $signatureValid) {
            $this->razorpayService->markPaymentFailed(
                $order,
                $validated['razorpay_order_id'],
                'Invalid Razorpay checkout signature.'
            );

            return back()->with('checkout_error', 'Payment signature verification failed. Please retry or contact support.');
        }

        $guestToken = $request->user()
            ? ''
            : $this->cartService->resolveGuestToken($request->session(), createIfMissing: false);

        try {
            $this->razorpayService->markOrderPaid(
                order: $order,
                gatewayOrderId: $validated['razorpay_order_id'],
                gatewayPaymentId: $validated['razorpay_payment_id'],
                signature: $validated['razorpay_signature'],
                method: 'razorpay',
                guestCartToken: $guestToken,
            );
        } catch (Throwable $e) {
            report($e);

            return back()->with('checkout_error', 'Stock changed while completing payment. Please contact Divya Shree Enterprises with order '.$order->order_number.'.');
        }

        return redirect()->route('checkout.confirmation', $order->order_number);
    }

    public function confirmation(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['items', 'latestPayment', 'invoice'])
            ->firstOrFail();

        $this->authorizeOrderSessionOrUser($request, $order);

        return view('storefront.checkout.confirmation', compact('order'));
    }

    protected function authorizeOrderSessionOrUser(Request $request, Order $order): void
    {
        if ($order->user_id !== null) {
            abort_unless($request->user() !== null && $order->user_id === $request->user()->id, 403);

            return;
        }

        $allowedOrders = $request->session()->get('checkout_order_numbers', []);
        $ownsViaSession = is_array($allowedOrders) && in_array($order->order_number, $allowedOrders, true);
        abort_unless($ownsViaSession, 403);
    }
}
