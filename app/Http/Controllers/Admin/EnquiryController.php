<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquirySource;
use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEnquiryRequest;
use App\Models\Enquiry;
use App\Services\EnquiryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function __construct(
        private readonly EnquiryService $enquiryService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = EnquiryStatus::tryFrom((string) $request->query('status', ''));
        $sourceFilter = EnquirySource::tryFrom((string) $request->query('source', ''));
        $search = trim((string) $request->query('search', ''));

        $enquiries = Enquiry::query()
            ->withCount('items')
            ->when($statusFilter, fn ($q, EnquiryStatus $s) => $q->where('status', $s->value))
            ->when($sourceFilter, fn ($q, EnquirySource $src) => $q->where('source', $src->value))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(fn ($sub) => $sub
                    ->where('reference_number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.enquiries.index', [
            'enquiries' => $enquiries,
            'statusFilter' => $statusFilter,
            'sourceFilter' => $sourceFilter,
            'search' => $search,
            'statuses' => EnquiryStatus::cases(),
            'sources' => EnquirySource::cases(),
        ]);
    }

    public function show(Enquiry $enquiry): View
    {
        $enquiry->load(['items', 'statusLogs.changedBy', 'user']);

        return view('admin.enquiries.show', [
            'enquiry' => $enquiry,
            'statuses' => EnquiryStatus::cases(),
        ]);
    }

    public function update(UpdateEnquiryRequest $request, Enquiry $enquiry): RedirectResponse
    {
        $this->enquiryService->updateByAdmin($enquiry, $request->validated(), $request->user());

        return redirect()
            ->route('admin.enquiries.show', $enquiry)
            ->with('admin_status', "Enquiry {$enquiry->reference_number} updated.");
    }
}
