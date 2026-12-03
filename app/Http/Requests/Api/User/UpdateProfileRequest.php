<?php

namespace App\Http\Requests\Api\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'nullable|string|max:255',
            'username' => 'nullable|string|max:255',
            'biography' => 'nullable|string|max:1000',
            'profile' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'post_comment_permission' => 'nullable|integer',
            'post_like_permission' => 'nullable|integer',
            'account_type' => 'nullable|integer',
            'is_see_public_post' => 'nullable|integer',
            'is_hide_friend_activity' => 'nullable|integer',
            'undiscoverable' => 'nullable|integer',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json([
            'status'  => 0,
            'message' => getErrorAsString($validator->errors()),
        ], 400));
    }
}
