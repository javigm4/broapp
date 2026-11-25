<?php

namespace App\Http\Requests\Counter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCounterEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // Signed: positive to add, negative to subtract. 0 is meaningless.
            'amount' => ['nullable', 'integer', 'min:-1000', 'max:1000', Rule::notIn([0])],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
