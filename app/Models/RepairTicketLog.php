<?php

namespace App\Models;

use App\Enums\RepairTicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairTicketLog extends Model
{
    protected $fillable = [
        'repair_ticket_id',
        'changed_by_user_id',
        'old_status',
        'new_status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'old_status' => RepairTicketStatus::class,
            'new_status' => RepairTicketStatus::class,
        ];
    }

    public function repairTicket(): BelongsTo
    {
        return $this->belongsTo(RepairTicket::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
