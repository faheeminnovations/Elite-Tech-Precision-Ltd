<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $regionId = $this->route('region')?->id ?? $this->route('region');

        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('regions', 'name')->ignore($regionId)],
        ];
    }
}
