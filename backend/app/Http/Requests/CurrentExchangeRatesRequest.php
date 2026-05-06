<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesListInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CurrentExchangeRatesRequest extends FormRequest
{
    use NormalizesListInputs;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeListInputs(['bank', 'currency']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'bank' => ['nullable', 'array'],
            'bank.*' => ['string'],
            'currency' => ['nullable', 'array'],
            'currency.*' => ['string', 'size:3', Rule::in($this->supportedCurrencies())],
        ];
    }
}
