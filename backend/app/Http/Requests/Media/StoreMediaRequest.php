<?php

namespace App\Http\Requests\Media;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // 15MB to match nginx's client_max_body_size in production — real
            // phone camera photos routinely blow past the old 5MB cap. heic/heif
            // covers iPhone photos that reach the server without Safari's usual
            // auto-conversion to JPEG.
            'image' => ['required', 'file', 'max:15360', 'mimes:jpg,jpeg,png,webp,heic,heif'],
        ];
    }
}
