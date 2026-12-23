<?php

namespace App\Http\Requests\Admin;

use App\Enums\RepairTicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRepairTicketRequest extends FormRequest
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
            'status' => ['required', Rule::enum(RepairTicketStatus::class)],
            'technician_name' => ['nullable', 'string', 'max:100'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'final_cost' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'warranty_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'diagnosis_notes' => ['nullable', 'string', 'max:2000'],
            'internal_admin_note' => ['nullable', 'string', 'max:2000'],
            'promised_ready_at' => ['nullable', 'date'],
            'status_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
