<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\RepairTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\RepairTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountRepairController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = RepairTicketStatus::tryFrom((string) $request->query('status', ''));

        $tickets = RepairTicket::query()
            ->where('user_id', $request->user()->id)
            ->when($statusFilter, fn ($q, RepairTicketStatus $s) => $q->where('status', $s->value))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('account.repairs.index', [
            'tickets' => $tickets,
            'activeStatus' => $statusFilter,
            'statuses' => RepairTicketStatus::cases(),
        ]);
    }

    public function show(RepairTicket $repairTicket): View
    {
        Gate::authorize('view', $repairTicket);

        $repairTicket->load('statusLogs');

        return view('account.repairs.show', ['ticket' => $repairTicket]);
    }
}
