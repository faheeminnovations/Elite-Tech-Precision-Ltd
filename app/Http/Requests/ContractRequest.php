<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use App\Models\Door;

class ContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'site_id' => $isUpdate ? ['sometimes', 'nullable', 'exists:customer_sites,id'] : ['required', 'exists:customer_sites,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:150'],
            'region_id' => ['nullable', 'exists:regions,id'],
            'door_ids' => ['nullable', 'array'],
            'door_ids.*' => ['integer', 'exists:doors,id'],
            'door_id' => ['nullable', 'integer', 'exists:doors,id'],
            'contract_ref' => ['nullable', 'string', 'max:150'],
            'job_ref' => ['nullable', 'string', 'max:150'],
            'start_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'contract_value' => ['nullable', 'numeric', 'min:0'],
            'frequency' => ['nullable', 'string', 'max:100'],
            'last_ppm_date' => ['nullable', 'date'],
            'next_ppm_due' => ['nullable', 'date'],
            'next_email_due' => ['nullable', 'date'],
            'customer_contact' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'mailing_enabled' => ['nullable', 'boolean'],
            'mailing_frequency' => ['nullable', 'string', 'in:none,daily,weekly,monthly,quarterly,yearly,custom'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $siteId = $this->input('site_id');
                if (! $siteId) {
                    return;
                }

                $doorIds = array_filter((array) $this->input('door_ids', []));
                if ($this->filled('door_id')) {
                    $doorIds[] = (int) $this->input('door_id');
                }
                $doorIds = array_unique($doorIds);

                if (! empty($doorIds)) {
                    $invalidCount = Door::whereIn('id', $doorIds)
                        ->where('customer_site_id', '!=', $siteId)
                        ->count();
                    if ($invalidCount > 0) {
                        $validator->errors()->add('door_ids', 'One or more selected doors do not belong to the chosen site.');
                    }
                }
            },
        ];
    }
}
