<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:180', 'excerpt' => 'required|string|max:500', 'body' => 'required|string|max:100000',
            'category_id' => 'required|integer|exists:categories,id', 'tags' => 'sometimes|array|max:15', 'tags.*' => 'integer|distinct|exists:tags,id',
            'status' => 'required|in:draft,published', 'feature_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|extensions:jpg,jpeg,png,webp|max:2048|dimensions:max_width=5000,max_height=5000',
            'meta_title' => 'nullable|string|max:100', 'meta_description' => 'nullable|string|max:255',
        ];
    }
}
