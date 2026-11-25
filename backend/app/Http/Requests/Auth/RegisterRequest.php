<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'birthdate' => ['required', 'date', 'before_or_equal:' . now()->subYears(config('broapp.min_age'))->toDateString()],
        ];
    }

    public function messages(): array
    {
        return [
            'birthdate.before_or_equal' => 'Debes tener al menos ' . config('broapp.min_age') . ' años para registrarte.',
        ];
    }
}
