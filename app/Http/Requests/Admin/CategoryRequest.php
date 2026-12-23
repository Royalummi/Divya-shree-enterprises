<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductType;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $slugInput = trim((string) $this->input('slug', ''));
        $nameInput = trim((string) $this->input('name', ''));

        $this->merge([
            'name' => $nameInput,
            'slug' => Str::slug($slugInput !== '' ? $slugInput : $nameInput),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $categoryId = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', Rule::unique(Category::class, 'slug')->ignore($categoryId)],
            'product_type' => ['required', Rule::enum(ProductType::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }
}
