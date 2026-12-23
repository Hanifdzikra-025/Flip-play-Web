<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Media $media */
        $media = $this->route('media');

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('media', 'title')->ignore($media)],
            'type' => ['sometimes', 'required', Rule::in(['anime', 'drama', 'manga', 'novel'])],
            'genre' => ['sometimes', 'nullable', 'string', 'max:100'],
            'year' => ['sometimes', 'required', 'integer', 'between:1,65535'],
            'episodes' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'],
            'author' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'thumbnail' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
