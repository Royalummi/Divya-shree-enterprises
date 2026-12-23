<?php

namespace App\Http\Requests\Storefront;

use App\Services\EnquiryService;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $input = [];
        if ($this->has('customer_phone')) {
            $input['customer_phone'] = EnquiryService::normalizePhone((string) $this->input('customer_phone'));
        }
        if ($this->has('pincode')) {
            $input['pincode'] = preg_replace('/\D+/', '', (string) $this->input('pincode')) ?? '';
        }
        if ($this->has('billing_gstin')) {
            $gstin = strtoupper(trim((string) $this->input('billing_gstin')));
            $input['billing_gstin'] = $gstin !== '' ? $gstin : null;
        }
        if ($input !== []) {
            $this->merge($input);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $usingSavedAddress = $this->filled('address_id');

        return [
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'customer_name' => [$usingSavedAddress ? 'nullable' : 'required', 'string', 'max:120'],
            'customer_phone' => [$usingSavedAddress ? 'nullable' : 'required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'customer_email' => ['nullable', 'email', 'max:160'],
            'address_line_1' => [$usingSavedAddress ? 'nullable' : 'required', 'string', 'max:200'],
            'address_line_2' => ['nullable', 'string', 'max:200'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'city' => [$usingSavedAddress ? 'nullable' : 'required', 'string', 'max:100'],
            'state' => [$usingSavedAddress ? 'nullable' : 'required', 'string', 'max:100'],
            'pincode' => [$usingSavedAddress ? 'nullable' : 'required', 'string', 'regex:/^\d{6}$/'],
            'billing_gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'save_address' => ['nullable', 'boolean'],
            'website' => ['nullable', 'max:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'pincode.regex' => 'Please enter a valid 6-digit Indian PIN code.',
            'billing_gstin.regex' => 'Please enter a valid 15-character GSTIN.',
        ];
    }
}
