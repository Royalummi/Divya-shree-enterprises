<?php

namespace App\Http\Requests\Storefront;

use App\Services\EnquiryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRepairTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('customer_phone')) {
            $this->merge([
                'customer_phone' => EnquiryService::normalizePhone((string) $this->input('customer_phone')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'customer_email' => ['nullable', 'email', 'max:160'],
            'device_brand' => ['required', 'string', 'max:80'],
            'device_model' => ['required', 'string', 'max:120'],
            'imei_or_serial' => ['nullable', 'string', 'max:40'],
            'issue_category' => ['required', 'string', Rule::in([
                'Broken Display / Touch',
                'Battery Replacement',
                'Charging Port / IC',
                'Camera / Speaker / Mic',
                'Water Damage / Motherboard',
                'Software / Diagnostics',
                'Other Hardware Issue',
            ])],
            'problem_description' => ['required', 'string', 'max:2000'],
            'website' => ['nullable', 'max:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
        ];
    }
}
