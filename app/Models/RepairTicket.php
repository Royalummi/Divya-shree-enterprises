<?php

namespace App\Models;

use App\Enums\RepairTicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairTicket extends Model
{
    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'device_brand',
        'device_model',
        'imei_or_serial',
        'issue_category',
        'problem_description',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost' => 'decimal:2',
            'final_cost' => 'decimal:2',
            'warranty_days' => 'integer',
            'status' => RepairTicketStatus::class,
            'promised_ready_at' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(RepairTicketLog::class)->orderByDesc('id');
    }

    public function maskedIdentifier(): ?string
    {
        $val = trim((string) $this->imei_or_serial);
        if ($val === '') {
            return null;
        }
        if (strlen($val) <= 4) {
            return '****'.$val;
        }

        return str_repeat('*', max(4, strlen($val) - 4)).substr($val, -4);
    }
}
