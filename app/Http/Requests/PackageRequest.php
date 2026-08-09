<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_unit' => ['required', Rule::in(['hour', 'day', 'week', 'month'])],
            'duration_value' => ['required', 'integer', 'min:1'],
            'speed_limit_mbps' => ['nullable', 'numeric', 'min:0'],
            'device_limit' => ['nullable', 'integer', 'min:1', 'max:20'],
            'hotspot_profile' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
