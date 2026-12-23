<?php

namespace App\Services;

use App\Enums\RepairTicketStatus;
use App\Models\RepairTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RepairService
{
    public function __construct(
        private readonly NotificationDispatchService $notifications,
    ) {}
    /**
     * Create a new customer or admin-logged repair ticket with audited initial status.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTicket(array $data, ?User $user = null, ?string $ipAddress = null): RepairTicket
    {
        return DB::transaction(function () use ($data, $user, $ipAddress): RepairTicket {
            $ticket = new RepairTicket([
                'user_id' => $user?->id,
                'customer_name' => trim((string) $data['customer_name']),
                'customer_phone' => EnquiryService::normalizePhone((string) $data['customer_phone']),
                'customer_email' => ! empty($data['customer_email']) ? trim((string) $data['customer_email']) : null,
                'device_brand' => trim((string) $data['device_brand']),
                'device_model' => trim((string) $data['device_model']),
                'imei_or_serial' => ! empty($data['imei_or_serial']) ? strtoupper(trim((string) $data['imei_or_serial'])) : null,
                'issue_category' => trim((string) $data['issue_category']),
                'problem_description' => trim((string) $data['problem_description']),
            ]);

            $ticket->ticket_number = $this->generateTicketNumber();
            $ticket->status = RepairTicketStatus::Received;
            $ticket->ip_address = $ipAddress;
            $ticket->save();

            $ticket->statusLogs()->create([
                'changed_by_user_id' => $user?->id,
                'old_status' => null,
                'new_status' => RepairTicketStatus::Received->value,
                'note' => 'Repair ticket logged with Divya Shree Enterprises workshop desk.',
            ]);

            return $ticket->fresh('statusLogs');
        });
    }

    /**
     * Admin workbench status, technician, quote, and diagnosis update with audit logging.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateByAdmin(RepairTicket $ticket, array $data, User $admin): RepairTicket
    {
        $updated = DB::transaction(function () use ($ticket, $data, $admin): RepairTicket {
            $oldStatus = $ticket->status;
            $newStatus = RepairTicketStatus::from((string) $data['status']);

            $ticket->status = $newStatus;
            $ticket->technician_name = isset($data['technician_name']) && trim((string) $data['technician_name']) !== ''
                ? trim((string) $data['technician_name'])
                : null;
            $ticket->estimated_cost = isset($data['estimated_cost']) && $data['estimated_cost'] !== ''
                ? $data['estimated_cost']
                : null;
            $ticket->final_cost = isset($data['final_cost']) && $data['final_cost'] !== ''
                ? $data['final_cost']
                : null;
            $ticket->warranty_days = (int) ($data['warranty_days'] ?? $ticket->warranty_days ?? 30);
            $ticket->diagnosis_notes = isset($data['diagnosis_notes']) && trim((string) $data['diagnosis_notes']) !== ''
                ? trim((string) $data['diagnosis_notes'])
                : null;
            $ticket->internal_admin_note = isset($data['internal_admin_note']) && trim((string) $data['internal_admin_note']) !== ''
                ? trim((string) $data['internal_admin_note'])
                : null;
            $ticket->promised_ready_at = ! empty($data['promised_ready_at']) ? $data['promised_ready_at'] : null;

            if ($newStatus === RepairTicketStatus::Delivered && $ticket->completed_at === null) {
                $ticket->completed_at = now();
            }

            $ticket->save();

            $note = isset($data['status_note']) && trim((string) $data['status_note']) !== ''
                ? trim((string) $data['status_note'])
                : "Repair status updated from {$oldStatus->label()} to {$newStatus->label()}.";

            if ($oldStatus !== $newStatus || ! empty($data['status_note'])) {
                $ticket->statusLogs()->create([
                    'changed_by_user_id' => $admin->id,
                    'old_status' => $oldStatus->value,
                    'new_status' => $newStatus->value,
                    'note' => $note,
                ]);
            }

            return $ticket->fresh('statusLogs.changedBy');
        });

        $this->notifications->sendRepairStatusUpdated($updated);

        return $updated;
    }

    private function generateTicketNumber(): string
    {
        $prefix = 'DSE-REP-'.now()->format('Ym').'-';

        $latest = RepairTicket::query()
            ->where('ticket_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('ticket_number');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = RepairTicket::query()->where('ticket_number', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
