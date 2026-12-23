<?php

namespace App\Services;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ProductCatalogService
{
    public function __construct(
        private readonly ProductImageService $imageService,
    ) {}

    /**
     * Create a product with its type-specific specification and uploaded images atomically.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function create(array $data, array $images = []): Product
    {
        return DB::transaction(function () use ($data, $images): Product {
            $product = Product::create($this->productAttributes($data));

            $this->syncTypeSpecs($product, $data);

            if ($images !== []) {
                $this->imageService->storeImages($product, $images);
            }

            return $product->load(['brand', 'category', 'images', 'phoneSpec', 'componentSpec']);
        });
    }

    /**
     * Update a product, synchronize its type-specific specs, and append any uploaded images.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function update(Product $product, array $data, array $images = []): Product
    {
        return DB::transaction(function () use ($product, $data, $images): Product {
            $product->update($this->productAttributes($data));

            $this->syncTypeSpecs($product, $data);

            if ($images !== []) {
                $this->imageService->storeImages($product, $images);
            }

            return $product->load(['brand', 'category', 'images', 'phoneSpec', 'componentSpec']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function productAttributes(array $data): array
    {
        return [
            'sku' => $data['sku'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'product_type' => $data['product_type'],
            'brand_id' => $data['brand_id'],
            'category_id' => $data['category_id'],
            'price' => $data['price'],
            'compare_at_price' => $data['compare_at_price'] ?? null,
            'stock_quantity' => $data['stock_quantity'],
            'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 2),
            'warranty_days' => $data['warranty_days'],
            'hsn_code' => ! empty($data['hsn_code']) ? $data['hsn_code'] : '8517',
            'gst_rate' => $data['gst_rate'] ?? (float) config('store.default_gst_rate', 18.00),
            'allow_direct_checkout' => (bool) ($data['allow_direct_checkout'] ?? true),
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncTypeSpecs(Product $product, array $data): void
    {
        $type = ProductType::from((string) $data['product_type']);

        if ($type->isPhone()) {
            $product->componentSpec()->delete();

            $product->phoneSpec()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'model_name' => $data['model_name'],
                    'storage_gb' => $data['storage_gb'] ?? null,
                    'ram_gb' => $data['ram_gb'] ?? null,
                    'color' => $data['color'] ?? null,
                    'battery_health_percent' => $data['battery_health_percent'] ?? null,
                    'condition_grade' => $data['condition_grade'],
                    'network_type' => $data['network_type'] ?? null,
                    'imei_last_4' => $data['imei_last_4'] ?? null,
                    'repair_summary' => $type === ProductType::RepairedPhone ? ($data['repair_summary'] ?? null) : null,
                    'included_accessories' => $data['included_accessories'] ?? null,
                ]
            );
        } else {
            $product->phoneSpec()->delete();

            $product->componentSpec()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'component_type' => $data['component_type'],
                    'compatible_models' => $data['compatible_models'],
                    'quality_grade' => $data['quality_grade'],
                    'part_number' => $data['part_number'] ?? null,
                ]
            );
        }
    }
}
