<?php

namespace App\Http\Requests\Admin;

use App\Enums\InventoryUnitStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'imei_number' => $this->filled('imei_number') ? strtoupper(trim((string) $this->input('imei_number'))) : null,
            'serial_number' => $this->filled('serial_number') ? strtoupper(trim((string) $this->input('serial_number'))) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'imei_number' => ['nullable', 'string', 'max:20', 'unique:inventory_units,imei_number', 'required_without:serial_number'],
            'serial_number' => ['nullable', 'string', 'max:64', 'required_without:imei_number'],
            'battery_health_percent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'cosmetic_grade' => ['nullable', 'string', 'max:32'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'status' => ['nullable', Rule::enum(InventoryUnitStatus::class)],
            'qc_notes' => ['nullable', 'string', 'max:300'],
        ];
    }
}
