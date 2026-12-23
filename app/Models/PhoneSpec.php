<?php

namespace App\Models;

use App\Enums\ConditionGrade;
use Database\Factories\PhoneSpecFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhoneSpec extends Model
{
    /** @use HasFactory<PhoneSpecFactory> */
    use HasFactory;

    protected $fillable = [
        'product_id',
        'model_name',
        'storage_gb',
        'ram_gb',
        'color',
        'battery_health_percent',
        'condition_grade',
        'network_type',
        'imei_last_4',
        'repair_summary',
        'included_accessories',
    ];

    protected function casts(): array
    {
        return [
            'storage_gb' => 'integer',
            'ram_gb' => 'integer',
            'battery_health_percent' => 'integer',
            'condition_grade' => ConditionGrade::class,
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
