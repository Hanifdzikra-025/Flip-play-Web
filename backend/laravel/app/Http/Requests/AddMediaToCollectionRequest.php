<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddMediaToCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'media_id' => [
                'required',
                'integer',
                'exists:media,id',
                Rule::unique('media_user', 'media_id')->where('user_id', $user->id),
            ],
        ];
    }
}
