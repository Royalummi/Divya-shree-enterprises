<?php

namespace App\Http\Requests\Storefront;

use App\Services\EnquiryService;
use Illuminate\Foundation\Http\FormRequest;

class TrackEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reference_number' => strtoupper(trim((string) $this->input('reference_number', ''))),
            'customer_phone' => EnquiryService::normalizePhone((string) $this->input('customer_phone', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reference_number' => ['required', 'string', 'max:32'],
            'customer_phone' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
        ];
    }
}
