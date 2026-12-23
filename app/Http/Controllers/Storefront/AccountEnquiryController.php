<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountEnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = EnquiryStatus::tryFrom((string) $request->query('status', ''));

        $enquiries = Enquiry::query()
            ->where('user_id', $user->id)
            ->when($statusFilter, fn ($q, EnquiryStatus $status) => $q->where('status', $status->value))
            ->with('items')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'total' => Enquiry::where('user_id', $user->id)->count(),
            'active' => Enquiry::where('user_id', $user->id)
                ->whereIn('status', [EnquiryStatus::New->value, EnquiryStatus::Contacted->value])
                ->count(),
            'quoted' => Enquiry::where('user_id', $user->id)
                ->where('status', EnquiryStatus::Quoted->value)
                ->count(),
        ];

        return view('account.enquiries.index', [
            'enquiries' => $enquiries,
            'counts' => $counts,
            'activeStatus' => $statusFilter,
            'statuses' => EnquiryStatus::cases(),
        ]);
    }

    public function show(Enquiry $enquiry): View
    {
        Gate::authorize('view', $enquiry);

        $enquiry->load(['items', 'statusLogs']);

        return view('account.enquiries.show', [
            'enquiry' => $enquiry,
        ]);
    }
}
