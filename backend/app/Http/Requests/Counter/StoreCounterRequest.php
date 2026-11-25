<?php

namespace App\Http\Requests\Counter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['individual', 'group'])],
            'subject_user_id' => [
                Rule::requiredIf(fn () => $this->input('type') === 'individual'),
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'target_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}
