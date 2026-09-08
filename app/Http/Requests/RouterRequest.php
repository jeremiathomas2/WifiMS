<?php

namespace App\Http\Requests;

use App\Models\Router;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RouterRequest extends FormRequest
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
        $vendor = $this->input('vendor', 'mikrotik');
        $isMikrotik = $vendor === 'mikrotik';

        return [
            'branch_id' => ['nullable', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:255'],
            'vendor' => ['sometimes', Rule::in(array_keys(Router::vendorOptions()))],
            'ip_address' => [Rule::requiredIf($isMikrotik), 'nullable', 'ip'],
            'api_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'api_ssl' => ['sometimes', 'boolean'],
            'api_cert_fingerprint' => ['nullable', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'base_url' => ['nullable', 'url'],
            'site_id' => ['nullable', 'string', 'max:255'],
            'model_name' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
        ];
    }
}