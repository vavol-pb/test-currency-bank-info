<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesListInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubscriptionRequest extends FormRequest
{
    use NormalizesListInputs;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeListInputs(['banks', 'currencies']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'event_type' => ['sometimes', 'string', Rule::in(['currency_rate_change', 'bank_rate_change'])],
            'banks' => ['sometimes', 'array'],
            'banks.*' => ['string', 'max:64'],
            'currencies' => ['sometimes', 'array'],
            'currencies.*' => ['string', 'size:3', Rule::in($this->supportedCurrencies())],
            'rate_kind' => ['sometimes', 'nullable', 'string', Rule::in(['buy', 'sell', 'official'])],
            'is_active' => ['sometimes', 'boolean'],
            'email_notifications_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
