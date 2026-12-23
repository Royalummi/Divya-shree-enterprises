<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PreferredContact;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddToEnquiryCartRequest;
use App\Http\Requests\Storefront\UpdateEnquiryCartItemRequest;
use App\Models\EnquiryCartItem;
use App\Models\Product;
use App\Services\EnquiryCartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryCartController extends Controller
{
    public function __construct(
        private readonly EnquiryCartService $cartService,
    ) {}

    public function index(Request $request): View
    {
        $guestToken = $request->user()
            ? ''
            : $this->cartService->resolveGuestToken($request->session(), createIfMissing: false);

        $items = $this->cartService->getItems($request->user(), $guestToken);
        $estimatedTotal = $items->sum(fn (EnquiryCartItem $item) => $item->lineEstimate());

        return view('storefront.enquiry-cart.index', [
            'items' => $items,
            'estimatedTotal' => $estimatedTotal,
            'contactOptions' => PreferredContact::cases(),
        ]);
    }

    public function store(AddToEnquiryCartRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $product = Product::active()->findOrFail((int) $validated['product_id']);
        $guestToken = $request->user()
            ? ''
            : $this->cartService->resolveGuestToken($request->session());

        $this->cartService->addProduct(
            product: $product,
            quantity: (int) ($validated['quantity'] ?? 1),
            notes: $validated['notes'] ?? null,
            user: $request->user(),
            guestToken: $guestToken,
        );

        if (($validated['redirect_to'] ?? null) === 'checkout') {
            return redirect()->route('checkout.index');
        }

        return back()->with('cart_status', "{$product->name} added to your Cart.");
    }

    public function update(UpdateEnquiryCartItemRequest $request, EnquiryCartItem $item): RedirectResponse
    {
        $validated = $request->validated();
        $guestToken = $request->user()
            ? ''
            : $this->cartService->resolveGuestToken($request->session(), createIfMissing: false);

        $this->cartService->updateItem(
            item: $item,
            quantity: (int) $validated['quantity'],
            notes: $validated['notes'] ?? null,
            user: $request->user(),
            guestToken: $guestToken,
        );

        if (! empty($validated['return_back'])) {
            return back()->with('cart_status', 'Cart quantity updated.');
        }

        return redirect()->route('enquiry-cart.index')->with('cart_status', 'Enquiry Cart updated.');
    }

    public function destroy(Request $request, EnquiryCartItem $item): RedirectResponse
    {
        $guestToken = $request->user()
            ? ''
            : $this->cartService->resolveGuestToken($request->session(), createIfMissing: false);

        $this->cartService->removeItem($item, $request->user(), $guestToken);

        return redirect()->route('enquiry-cart.index')->with('cart_status', 'Item removed from Enquiry Cart.');
    }
}
