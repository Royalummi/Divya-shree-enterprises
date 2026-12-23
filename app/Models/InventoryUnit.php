<?php

namespace App\Models;

use App\Enums\InventoryUnitStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryUnit extends Model
{
    protected $fillable = [
        'product_id',
        'order_id',
        'imei_number',
        'serial_number',
        'battery_health_percent',
        'cosmetic_grade',
        'purchase_cost',
        'status',
        'qc_notes',
        'reserved_until',
        'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'battery_health_percent' => 'integer',
            'purchase_cost' => 'decimal:2',
            'status' => InventoryUnitStatus::class,
            'reserved_until' => 'datetime',
            'sold_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', InventoryUnitStatus::Available->value);
    }
}
