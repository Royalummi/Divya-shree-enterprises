<?php

namespace App\Models;

use App\Enums\ComponentQualityGrade;
use App\Enums\ComponentType;
use Database\Factories\ComponentSpecFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComponentSpec extends Model
{
    /** @use HasFactory<ComponentSpecFactory> */
    use HasFactory;

    protected $fillable = [
        'product_id',
        'component_type',
        'compatible_models',
        'quality_grade',
        'part_number',
    ];

    protected function casts(): array
    {
        return [
            'component_type' => ComponentType::class,
            'quality_grade' => ComponentQualityGrade::class,
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
