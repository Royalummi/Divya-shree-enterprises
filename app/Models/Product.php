<?php

namespace App\Models;

use App\Enums\ComponentType;
use App\Enums\ConditionGrade;
use App\Enums\ProductType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'sku',
        'name',
        'slug',
        'product_type',
        'brand_id',
        'category_id',
        'price',
        'compare_at_price',
        'stock_quantity',
        'low_stock_threshold',
        'warranty_days',
        'hsn_code',
        'gst_rate',
        'short_description',
        'description',
        'is_featured',
        'is_active',
        'allow_direct_checkout',
    ];

    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'warranty_days' => 'integer',
            'gst_rate' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'allow_direct_checkout' => 'boolean',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function phoneSpec(): HasOne
    {
        return $this->hasOne(PhoneSpec::class);
    }

    public function componentSpec(): HasOne
    {
        return $this->hasOne(ComponentSpec::class);
    }

    public function inventoryUnits(): HasMany
    {
        return $this->hasMany(InventoryUnit::class)->latest('id');
    }

    public function purchaseLogs(): HasMany
    {
        return $this->hasMany(PurchaseLog::class)->latest('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->latest('id');
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->where('is_approved', true)->latest('id');
    }

    public function bulkPricingTiers(): HasMany
    {
        return $this->hasMany(BulkPricingTier::class)->orderBy('min_quantity');
    }

    public function effectiveUnitPriceForQuantity(int $quantity): float
    {
        $basePrice = (float) $this->price;
        if ($quantity <= 1) {
            return $basePrice;
        }

        $tiers = $this->relationLoaded('bulkPricingTiers')
            ? $this->bulkPricingTiers
            : $this->bulkPricingTiers()->get();

        $matched = $tiers
            ->where('min_quantity', '<=', $quantity)
            ->sortByDesc('min_quantity')
            ->first();

        return $matched ? min($basePrice, (float) $matched->unit_price) : $basePrice;
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= ($this->low_stock_threshold ?? 2);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_quantity', '>', 0);
    }

    /**
     * Apply parameterized storefront filters without raw SQL interpolation.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $productType = isset($filters['product_type']) ? ProductType::tryFrom((string) $filters['product_type']) : null;
        $conditionGrade = isset($filters['condition_grade']) ? ConditionGrade::tryFrom((string) $filters['condition_grade']) : null;
        $componentType = isset($filters['component_type']) ? ComponentType::tryFrom((string) $filters['component_type']) : null;

        return $query
            ->when($productType, fn (Builder $q, ProductType $type) => $q->where('product_type', $type->value))
            ->when($filters['brand'] ?? null, function (Builder $q, mixed $brand): void {
                $q->whereHas('brand', fn (Builder $b) => $b->where('slug', (string) $brand)->orWhere('id', is_numeric($brand) ? (int) $brand : 0));
            })
            ->when($filters['category'] ?? null, function (Builder $q, mixed $category): void {
                $q->whereHas('category', fn (Builder $c) => $c->where('slug', (string) $category)->orWhere('id', is_numeric($category) ? (int) $category : 0));
            })
            ->when($conditionGrade, function (Builder $q, ConditionGrade $grade): void {
                $q->whereHas('phoneSpec', fn (Builder $p) => $p->where('condition_grade', $grade->value));
            })
            ->when($componentType, function (Builder $q, ComponentType $type): void {
                $q->whereHas('componentSpec', fn (Builder $c) => $c->where('component_type', $type->value));
            })
            ->when(! empty($filters['in_stock']), fn (Builder $q) => $q->where('stock_quantity', '>', 0))
            ->when(isset($filters['price_min']) && is_numeric($filters['price_min']), fn (Builder $q) => $q->where('price', '>=', (float) $filters['price_min']))
            ->when(isset($filters['price_max']) && is_numeric($filters['price_max']), fn (Builder $q) => $q->where('price', '<=', (float) $filters['price_max']))
            ->when(filled($filters['search'] ?? null), function (Builder $q) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('short_description', 'like', $term)
                        ->orWhereHas('brand', fn (Builder $b) => $b->where('name', 'like', $term))
                        ->orWhereHas('phoneSpec', fn (Builder $p) => $p->where('model_name', 'like', $term))
                        ->orWhereHas('componentSpec', fn (Builder $c) => $c->where('compatible_models', 'like', $term)->orWhere('part_number', 'like', $term));
                });
            });
    }

    /**
     * Apply explicit allowlist sorting.
     */
    public function scopeSorted(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'price_asc' => $query->orderBy('price', 'asc')->orderByDesc('id'),
            'price_desc' => $query->orderBy('price', 'desc')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };
    }

    public function isInStock(): bool
    {
        return $this->stock_quantity > 0;
    }

    public function formattedPrice(): string
    {
        return '₹'.number_format((float) $this->price, 0);
    }

    public function warrantyLabel(): string
    {
        if ($this->warranty_days <= 0) {
            return 'No Warranty';
        }

        if ($this->warranty_days % 30 === 0 && $this->warranty_days >= 30) {
            $months = (int) ($this->warranty_days / 30);

            return $months === 1 ? '1 Month Warranty' : "{$months} Months Warranty";
        }

        return "{$this->warranty_days} Days Warranty";
    }
}
