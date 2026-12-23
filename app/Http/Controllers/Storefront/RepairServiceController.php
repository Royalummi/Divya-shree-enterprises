<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreRepairTicketRequest;
use App\Http\Requests\Storefront\TrackRepairTicketRequest;
use App\Models\RepairTicket;
use App\Services\RepairService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RepairServiceController extends Controller
{
    public function __construct(
        private readonly RepairService $repairService,
    ) {}

    public function create(): View
    {
        return view('storefront.repairs.create', [
            'issueCategories' => [
                'Broken Display / Touch',
                'Battery Replacement',
                'Charging Port / IC',
                'Camera / Speaker / Mic',
                'Water Damage / Motherboard',
                'Software / Diagnostics',
                'Other Hardware Issue',
            ],
        ]);
    }

    public function store(StoreRepairTicketRequest $request): RedirectResponse
    {
        $ticket = $this->repairService->createTicket(
            data: $request->validated(),
            user: $request->user(),
            ipAddress: $request->ip(),
        );

        $request->session()->push('repair_ticket_numbers', $ticket->ticket_number);

        return redirect()->route('repairs.confirmation', $ticket->ticket_number);
    }

    public function confirmation(Request $request, string $ticketNumber): View
    {
        $ticket = RepairTicket::query()
            ->where('ticket_number', $ticketNumber)
            ->firstOrFail();

        if ($ticket->user_id !== null) {
            abort_unless($request->user() !== null && ($request->user()->isAdmin() || $ticket->user_id === $request->user()->id), 403);
        } else {
            $allowed = $request->session()->get('repair_ticket_numbers', []);
            abort_unless(is_array($allowed) && in_array($ticket->ticket_number, $allowed, true), 403);
        }

        return view('storefront.repairs.confirmation', compact('ticket'));
    }

    public function trackForm(): View
    {
        return view('storefront.repairs.track', [
            'ticket' => null,
            'searched' => false,
        ]);
    }

    public function trackLookup(TrackRepairTicketRequest $request): View
    {
        $validated = $request->validated();

        $ticket = RepairTicket::query()
            ->where('ticket_number', $validated['ticket_number'])
            ->where('customer_phone', $validated['customer_phone'])
            ->with('statusLogs')
            ->first();

        return view('storefront.repairs.track', [
            'ticket' => $ticket,
            'searched' => true,
        ]);
    }
}
