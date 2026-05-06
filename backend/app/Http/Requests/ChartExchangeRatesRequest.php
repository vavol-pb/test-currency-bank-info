<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesListInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChartExchangeRatesRequest extends FormRequest
{
    use NormalizesListInputs;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeListInputs(['currency']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'source' => ['nullable', 'string', Rule::in(['average', 'nbu'])],
            'currency' => ['nullable', 'array'],
            'currency.*' => ['string', 'size:3', Rule::in($this->supportedCurrencies())],
        ];
    }
}
