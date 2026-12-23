<?php

namespace App\Http\Requests\Admin;

use App\Enums\EnquiryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnquiryRequest extends FormRequest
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
            'status' => ['required', Rule::enum(EnquiryStatus::class)],
            'quoted_total' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'customer_visible_note' => ['nullable', 'string', 'max:2000'],
            'internal_admin_note' => ['nullable', 'string', 'max:2000'],
            'status_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
