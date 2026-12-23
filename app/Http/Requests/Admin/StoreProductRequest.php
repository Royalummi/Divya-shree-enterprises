<?php

namespace App\Http\Requests\Admin;

use App\Enums\ComponentQualityGrade;
use App\Enums\ComponentType;
use App\Enums\ConditionGrade;
use App\Enums\ProductType;
use App\Models\Product;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name', ''));
        $slug = trim((string) $this->input('slug', ''));

        $this->merge([
            'name' => $name,
            'sku' => strtoupper(trim((string) $this->input('sku', ''))),
            'slug' => Str::slug($slug !== '' ? $slug : $name),
            'hsn_code' => $this->filled('hsn_code') ? strtoupper(trim((string) $this->input('hsn_code'))) : '8517',
            'is_featured' => $this->boolean('is_featured'),
            'is_active' => $this->boolean('is_active'),
            'allow_direct_checkout' => $this->has('allow_direct_checkout') ? $this->boolean('allow_direct_checkout') : true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $productId = $this->route('product')?->id;
        $type = (string) $this->input('product_type');
        $isPhone = in_array($type, [ProductType::UsedPhone->value, ProductType::RepairedPhone->value], true);
        $isComponent = $type === ProductType::Component->value;

        return [
            'sku' => ['required', 'string', 'max:64', Rule::unique(Product::class, 'sku')->ignore($productId)],
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:220', Rule::unique(Product::class, 'slug')->ignore($productId)],
            'product_type' => ['required', Rule::enum(ProductType::class)],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:500'],
            'warranty_days' => ['required', 'integer', 'min:0', 'max:1825'],
            'hsn_code' => ['nullable', 'string', 'max:16'],
            'gst_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'allow_direct_checkout' => ['boolean'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],

            // Phone specification fields
            'model_name' => [Rule::requiredIf($isPhone), 'nullable', 'string', 'max:120'],
            'storage_gb' => ['nullable', 'integer', 'min:4', 'max:4096'],
            'ram_gb' => ['nullable', 'integer', 'min:1', 'max:64'],
            'color' => ['nullable', 'string', 'max:60'],
            'battery_health_percent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'condition_grade' => [Rule::requiredIf($isPhone), 'nullable', Rule::enum(ConditionGrade::class)],
            'network_type' => ['nullable', Rule::in(['4G', '5G', '3G'])],
            'imei_last_4' => ['nullable', 'regex:/^\d{4}$/'],
            'repair_summary' => ['nullable', 'string', 'max:2000'],
            'included_accessories' => ['nullable', 'string', 'max:255'],

            // Component specification fields
            'component_type' => [Rule::requiredIf($isComponent), 'nullable', Rule::enum(ComponentType::class)],
            'compatible_models' => [Rule::requiredIf($isComponent), 'nullable', 'string', 'max:2000'],
            'quality_grade' => [Rule::requiredIf($isComponent), 'nullable', Rule::enum(ComponentQualityGrade::class)],
            'part_number' => ['nullable', 'string', 'max:100'],

            // Secure multi-image uploads (verifies real JPEG/PNG/WEBP binary image headers)
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        $fail('Invalid uploaded file.');

                        return;
                    }

                    $info = @getimagesize($value->getRealPath());
                    if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                        $fail('Uploaded file must be a valid JPG, PNG, or WEBP image.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'imei_last_4.regex' => 'IMEI reference must be exactly 4 digits.',
            'images.*.mimes' => 'Product images must be JPG, JPEG, PNG, or WEBP files.',
        ];
    }
}
