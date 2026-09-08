<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubscriberRequest extends FormRequest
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
            'branch_id' => ['nullable', 'exists:branches,id'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'status' => ['required', Rule::in(['active', 'expired', 'suspended', 'blocked'])],
            'device_limit' => ['nullable', 'integer', 'min:1', 'max:20'],
            'speed_limit_mbps' => ['nullable', 'numeric', 'min:0.5', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
