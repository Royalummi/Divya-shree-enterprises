<?php

namespace App\Http\Requests\Storefront;

use App\Services\EnquiryService;
use Illuminate\Foundation\Http\FormRequest;

class TrackRepairTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ticket_number' => strtoupper(trim((string) $this->input('ticket_number', ''))),
            'customer_phone' => EnquiryService::normalizePhone((string) $this->input('customer_phone', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ticket_number' => ['required', 'string', 'max:32'],
            'customer_phone' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
        ];
    }
}
