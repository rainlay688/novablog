<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('post')->isPublic();
    }

    public function rules(): array
    {
        return ['content' => 'required|string|max:2500', 'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')->where('post_id', $this->route('post')->id)->whereNull('parent_id')]];
    }
}
