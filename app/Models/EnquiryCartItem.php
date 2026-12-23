<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryCartItem extends Model
{
    protected $fillable = [
        'session_id',
        'user_id',
        'product_id',
        'quantity',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function effectiveUnitPrice(): float
    {
        if (! $this->product) {
            return 0.0;
        }

        return $this->product->effectiveUnitPriceForQuantity((int) $this->quantity);
    }

    public function lineEstimate(): float
    {
        return round($this->effectiveUnitPrice() * $this->quantity, 2);
    }
}
