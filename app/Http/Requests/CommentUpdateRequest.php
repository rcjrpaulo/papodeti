<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommentUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'content' => ['sometimes', 'required', 'string'],
            'article_id' => ['sometimes', 'required', 'integer', 'exists:articles,id'],
            'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        ];
    }
}
