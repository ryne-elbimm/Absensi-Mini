<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'task_date' => ['required', 'date'],
            'departments' => ['required', 'array', 'min:1'],
            'departments.*' => ['integer', 'exists:departments,id'],
        ];
    }
}
