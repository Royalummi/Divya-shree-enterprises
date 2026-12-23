<?php

namespace App\Http\Requests\Storefront;

use App\Enums\PreferredContact;
use App\Services\EnquiryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSingleProductEnquiryRequest extends FormRequest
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
            'city' => ['nullable', 'string', 'max:100'],
            'preferred_contact' => ['required', Rule::enum(PreferredContact::class)],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'item_note' => ['nullable', 'string', 'max:300'],
            'customer_message' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'max:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'website.max' => 'Invalid submission detected.',
        ];
    }
}
