<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryStatusLog extends Model
{
    protected $fillable = [
        'enquiry_id',
        'changed_by_user_id',
        'old_status',
        'new_status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'old_status' => EnquiryStatus::class,
            'new_status' => EnquiryStatus::class,
        ];
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
