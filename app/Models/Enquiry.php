<?php

namespace App\Models;

use App\Enums\EnquirySource;
use App\Enums\EnquiryStatus;
use App\Enums\PreferredContact;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enquiry extends Model
{
    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'city',
        'preferred_contact',
        'customer_message',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'preferred_contact' => PreferredContact::class,
            'status' => EnquiryStatus::class,
            'source' => EnquirySource::class,
            'quoted_total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(EnquiryItem::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(EnquiryStatusLog::class)->latest('id');
    }

    public function estimatedTotal(): float
    {
        return (float) $this->items->sum(fn (EnquiryItem $item) => (float) $item->unit_price_snapshot * $item->quantity);
    }

    public function formattedEstimatedTotal(): string
    {
        return '₹'.number_format($this->estimatedTotal(), 0);
    }
}
