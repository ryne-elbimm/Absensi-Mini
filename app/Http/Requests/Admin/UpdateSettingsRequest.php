<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:120'],
            'checkin_window_before_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'checkout_window_after_minutes' => ['required', 'integer', 'min:15', 'max:480'],
        ];
    }
}
