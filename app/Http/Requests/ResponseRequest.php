<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'site_id' => ['nullable', 'exists:customer_sites,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'region_id' => ['nullable', 'exists:regions,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'ppm_reference' => ['nullable', 'string', 'max:150'],
            'contract_ref' => ['nullable', 'string', 'max:150'],
            'job_ref' => ['nullable', 'string', 'max:150'],
            'ppm_due' => ['nullable', 'date'],
            'response' => ['required', 'string', 'in:awaiting,approved,reschedule,declined,completed,accepted,no_response'],
            'responded_on' => ['nullable', 'date'],
            'response_time' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
