<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RepairTicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRepairTicketRequest;
use App\Models\RepairTicket;
use App\Services\RepairService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RepairTicketController extends Controller
{
    public function __construct(
        private readonly RepairService $repairService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = RepairTicketStatus::tryFrom((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $tickets = RepairTicket::query()
            ->when($statusFilter, fn ($q, RepairTicketStatus $s) => $q->where('status', $s->value))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(fn ($sub) => $sub
                    ->where('ticket_number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term)
                    ->orWhere('device_model', 'like', $term));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.repairs.index', [
            'tickets' => $tickets,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statuses' => RepairTicketStatus::cases(),
        ]);
    }

    public function show(RepairTicket $repairTicket): View
    {
        $repairTicket->load(['user', 'statusLogs.changedBy']);

        return view('admin.repairs.show', [
            'ticket' => $repairTicket,
            'statuses' => RepairTicketStatus::cases(),
        ]);
    }

    public function update(UpdateRepairTicketRequest $request, RepairTicket $repairTicket): RedirectResponse
    {
        $this->repairService->updateByAdmin($repairTicket, $request->validated(), $request->user());

        return redirect()
            ->route('admin.repairs.show', $repairTicket)
            ->with('admin_status', "Repair ticket {$repairTicket->ticket_number} updated.");
    }
}
