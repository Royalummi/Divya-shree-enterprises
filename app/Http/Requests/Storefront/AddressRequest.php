<?php

namespace App\Http\Requests\Storefront;

use App\Services\EnquiryService;
use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => EnquiryService::normalizePhone((string) $this->input('phone')),
            ]);
        }

        if ($this->has('pincode')) {
            $this->merge([
                'pincode' => preg_replace('/\D+/', '', (string) $this->input('pincode')) ?? '',
            ]);
        }

        $this->merge([
            'is_default' => $this->boolean('is_default'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:40'],
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'address_line_1' => ['required', 'string', 'max:200'],
            'address_line_2' => ['nullable', 'string', 'max:200'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'regex:/^\d{6}$/'],
            'is_default' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'pincode.regex' => 'Please enter a valid 6-digit Indian PIN code.',
        ];
    }
}
