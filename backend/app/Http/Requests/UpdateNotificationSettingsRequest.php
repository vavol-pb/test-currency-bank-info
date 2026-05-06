<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email_notifications_enabled' => ['sometimes', 'boolean'],
            'significant_changes_enabled' => ['sometimes', 'boolean'],
            'threshold_percent' => ['sometimes', 'numeric', 'min:0.1', 'max:100'],
        ];
    }
}
