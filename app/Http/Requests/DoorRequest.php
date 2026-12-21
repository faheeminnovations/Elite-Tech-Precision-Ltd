<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DoorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_site_id' => ['required', 'exists:customer_sites,id'],
            'door_name' => ['required', 'string', 'max:255'],
            'location_details' => ['nullable', 'string', 'max:500'],
            'door_type' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,inactive,faulty'],
        ];
    }
}
