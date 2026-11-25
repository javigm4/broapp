<?php

namespace App\Http\Requests\Post;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'body' => ['required_without:image_path', 'nullable', 'string', 'max:2000'],
            'image_path' => ['required_without:body', 'nullable', 'string', 'url', 'max:2048'],
            'is_anonymous' => ['nullable', 'boolean'],
            'photo_chain_challenge_id' => ['nullable', 'integer', 'exists:photo_chain_challenges,id'],
            'parent_post_id' => ['nullable', 'integer', 'exists:posts,id'],
        ];
    }
}
