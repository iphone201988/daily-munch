<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class EditPostRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'post_id'        => 'required',
            'title'          => 'nullable|string|max:1000',
            'description'    => 'nullable|string|max:5000',
            'feeling_before_info' => 'nullable|string|max:2000',
            'feeling_after_info'  => 'nullable|string|max:2000',
            'media'          => 'nullable|array',
            'media.*'        => 'mimes:jpeg,png,jpg,gif,webp|max:10240',
            'video'          => 'nullable|array',
            'video.*'        => 'mimes:mp4,mov,avi,mkv|max:51200',
            'thumbnail'      => 'required_with:video|array',
            'thumbnail.*'    => 'mimes:jpeg,png,jpg|max:5120'
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        // Preserve exactly the original API response contract for validation failures
        throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json([
            'status'  => 0,
            'message' => getErrorAsString($validator->errors()),
        ], 400));
    }
}
