<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryItem extends Model
{
    protected $fillable = [
        'enquiry_id',
        'product_id',
        'product_name_snapshot',
        'product_sku_snapshot',
        'product_type_snapshot',
        'unit_price_snapshot',
        'quantity',
        'item_note',
    ];

    protected function casts(): array
    {
        return [
            'product_type_snapshot' => ProductType::class,
            'unit_price_snapshot' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lineTotal(): float
    {
        return (float) $this->unit_price_snapshot * $this->quantity;
    }

    public function formattedUnitPrice(): string
    {
        return '₹'.number_format((float) $this->unit_price_snapshot, 0);
    }
}
