<?php

namespace App\Http\Requests\Storefront;

use App\Enums\ComponentType;
use App\Enums\ConditionGrade;
use App\Enums\ProductType;
use Illuminate\Foundation\Http\FormRequest;

class ProductFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'product_type' => ['nullable', 'string', 'max:30'],
            'brand' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:140'],
            'condition_grade' => ['nullable', 'string', 'max:30'],
            'component_type' => ['nullable', 'string', 'max:60'],
            'price_min' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Return sanitized filter values mapped against known enums/allowlists.
     *
     * @return array<string, mixed>
     */
    public function safeFilters(): array
    {
        $data = $this->validated();

        return [
            'search' => isset($data['search']) ? trim((string) $data['search']) : null,
            'product_type' => ProductType::tryFrom((string) ($data['product_type'] ?? ''))?->value,
            'brand' => isset($data['brand']) ? trim((string) $data['brand']) : null,
            'category' => isset($data['category']) ? trim((string) $data['category']) : null,
            'condition_grade' => ConditionGrade::tryFrom((string) ($data['condition_grade'] ?? ''))?->value,
            'component_type' => ComponentType::tryFrom((string) ($data['component_type'] ?? ''))?->value,
            'price_min' => $data['price_min'] ?? null,
            'price_max' => $data['price_max'] ?? null,
            'in_stock' => ! empty($data['in_stock']),
            'sort' => in_array($data['sort'] ?? null, ['latest', 'price_asc', 'price_desc'], true)
                ? $data['sort']
                : 'latest',
        ];
    }
}
