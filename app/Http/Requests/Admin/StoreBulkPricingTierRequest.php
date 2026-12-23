<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreBulkPricingTierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'min_quantity' => ['required', 'integer', 'min:2', 'max:5000'],
            'unit_price' => ['required', 'numeric', 'min:1', 'max:9999999.99'],
        ];
    }
}
