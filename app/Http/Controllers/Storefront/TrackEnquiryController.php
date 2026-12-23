<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\TrackEnquiryRequest;
use App\Models\Enquiry;
use Illuminate\View\View;

class TrackEnquiryController extends Controller
{
    public function create(): View
    {
        return view('storefront.track-enquiry', [
            'enquiry' => null,
            'searched' => false,
        ]);
    }

    public function lookup(TrackEnquiryRequest $request): View
    {
        $validated = $request->validated();

        $enquiry = Enquiry::query()
            ->where('reference_number', $validated['reference_number'])
            ->where('customer_phone', $validated['customer_phone'])
            ->with(['items', 'statusLogs'])
            ->first();

        return view('storefront.track-enquiry', [
            'enquiry' => $enquiry,
            'searched' => true,
        ]);
    }
}
