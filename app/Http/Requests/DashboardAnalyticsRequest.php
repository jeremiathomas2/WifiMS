<?php

namespace App\Http\Requests;

use App\Models\Payment;
use App\Services\Analytics\AnalyticsPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardAnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'preset' => ['nullable', 'string', Rule::in(AnalyticsPeriod::PRESETS)],
            'from' => ['nullable', 'date', 'required_if:preset,custom'],
            'to' => ['nullable', 'date', 'required_if:preset,custom', 'after_or_equal:from'],
            'compare' => ['nullable', 'boolean'],
            'refresh' => ['nullable', 'boolean'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'status' => ['nullable', 'string', Rule::in([
                Payment::STATUS_PENDING,
                Payment::STATUS_SUCCESS,
                Payment::STATUS_FAILED,
                Payment::STATUS_REFUNDED,
            ])],
            'table_search' => ['nullable', 'string', 'max:100'],
            'table_sort' => ['nullable', 'string', Rule::in(['name', 'subscribers', 'active', 'revenue', 'transactions', 'share', 'growth'])],
            'table_direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
            'table_page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'table_per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'dataset' => ['nullable', 'string', Rule::in(['packages', 'branches'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.required_if' => 'Choose a start date for the custom analytics range.',
            'to.required_if' => 'Choose an end date for the custom analytics range.',
            'to.after_or_equal' => 'The end date must be on or after the start date.',
        ];
    }
}
