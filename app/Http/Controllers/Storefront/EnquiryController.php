<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreCartEnquiryRequest;
use App\Http\Requests\Storefront\StoreSingleProductEnquiryRequest;
use App\Models\Enquiry;
use App\Models\Product;
use App\Services\EnquiryCartService;
use App\Services\EnquiryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function __construct(
        private readonly EnquiryService $enquiryService,
        private readonly EnquiryCartService $cartService,
    ) {}

    public function storeSingle(StoreSingleProductEnquiryRequest $request, Product $product): RedirectResponse
    {
        $enquiry = $this->enquiryService->createSingleProductEnquiry(
            product: $product,
            payload: $request->validated(),
            user: $request->user(),
            ipAddress: $request->ip(),
        );

        $request->session()->push('confirmed_enquiry_refs', $enquiry->reference_number);

        return redirect()->route('enquiries.confirmation', $enquiry->reference_number);
    }

    public function storeFromCart(StoreCartEnquiryRequest $request): RedirectResponse
    {
        $guestToken = $request->user()
            ? ''
            : $this->cartService->resolveGuestToken($request->session(), createIfMissing: false);

        $enquiry = $this->enquiryService->createFromCart(
            payload: $request->validated(),
            user: $request->user(),
            sessionId: $guestToken,
            ipAddress: $request->ip(),
        );

        $request->session()->push('confirmed_enquiry_refs', $enquiry->reference_number);

        return redirect()->route('enquiries.confirmation', $enquiry->reference_number);
    }

    public function confirmation(Request $request, string $referenceNumber): View
    {
        $enquiry = Enquiry::query()
            ->where('reference_number', $referenceNumber)
            ->with('items')
            ->firstOrFail();

        if ($enquiry->user_id !== null) {
            abort_unless($request->user() !== null && $enquiry->user_id === $request->user()->id, 403);
        } else {
            $allowedRefs = $request->session()->get('confirmed_enquiry_refs', []);
            $ownsViaSession = is_array($allowedRefs) && in_array($enquiry->reference_number, $allowedRefs, true);
            abort_unless($ownsViaSession, 403);
        }

        return view('storefront.enquiries.confirmation', [
            'enquiry' => $enquiry,
        ]);
    }
}
