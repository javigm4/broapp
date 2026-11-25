<?php

namespace App\Http\Requests\Challenge;

use Illuminate\Foundation\Http\FormRequest;

class StoreChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'karma_reward' => ['required', 'integer', 'min:1', 'max:1000'],
            'target_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
