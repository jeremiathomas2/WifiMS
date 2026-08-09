<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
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
            'subscriber_id' => ['required', 'exists:subscribers,id'],
            'package_id' => ['required', 'exists:packages,id'],
            'method_id' => ['required', 'exists:payment_methods,id'],
        ];
    }
}
