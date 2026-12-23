<?php

namespace App\Http\Requests\Admin;

use App\Models\Brand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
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
        $brandId = $this->route('brand')?->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', Rule::unique(Brand::class, 'slug')->ignore($brandId)],
            'is_active' => ['boolean'],
        ];
    }
}
