<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductImageService
{
    /**
     * Store validated uploaded images under public disk using hashed filenames.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function storeImages(Product $product, array $files, ?int $primaryIndex = null): void
    {
        if ($files === []) {
            return;
        }

        DB::transaction(function () use ($product, $files, $primaryIndex): void {
            $hasPrimary = $product->images()->where('is_primary', true)->exists();
            $nextSortOrder = ((int) $product->images()->max('sort_order')) + 1;

            foreach (array_values($files) as $index => $file) {
                $path = Storage::disk('public')->putFile("products/{$product->id}", $file);

                $shouldBePrimary = $primaryIndex !== null
                    ? $index === $primaryIndex
                    : (! $hasPrimary && $index === 0);

                if ($shouldBePrimary && $hasPrimary) {
                    $product->images()->update(['is_primary' => false]);
                }

                $product->images()->create([
                    'image_path' => $path,
                    'alt_text' => $product->name,
                    'is_primary' => $shouldBePrimary,
                    'sort_order' => $nextSortOrder + $index,
                ]);

                if ($shouldBePrimary) {
                    $hasPrimary = true;
                }
            }
        });
    }

    /**
     * Delete a product image record and its underlying file from public storage.
     */
    public function deleteImage(ProductImage $image): void
    {
        DB::transaction(function () use ($image): void {
            $wasPrimary = $image->is_primary;
            $productId = $image->product_id;
            $path = $image->image_path;

            $image->delete();

            if ($path !== '' && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            if ($wasPrimary) {
                $replacement = ProductImage::where('product_id', $productId)
                    ->orderBy('sort_order')
                    ->first();

                if ($replacement) {
                    $replacement->update(['is_primary' => true]);
                }
            }
        });
    }
}
