<?php

namespace App\Http\Requests\Api;

use \Illuminate\Contracts\Validation\Validator;
use \Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'feeling_before' => 'required',
            'feeling_after'  => 'required',
            'title'          => 'nullable|string|max:1000',
            'description'    => 'nullable|string|max:5000',
            'feeling_before_info' => 'nullable|string|max:2000',
            'feeling_after_info'  => 'nullable|string|max:2000',
            'media'          => 'nullable|array',
            'media.*'        => 'mimes:jpeg,png,jpg,gif,webp|max:10240', // 10MB max per image
            'video'          => 'nullable|array',
            'video.*'        => 'mimes:mp4,mov,avi,mkv|max:51200', // 50MB max per video
            'thumbnail'      => 'required_with:video|array',
            'thumbnail.*'    => 'mimes:jpeg,png,jpg|max:5120' // 5MB max per thumbnail
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        // Preserve exactly the original API response contract for validation failures
        throw new HttpResponseException(response()->json([
            'status'  => 0,
            'message' => getErrorAsString($validator->errors()),
        ], 400));
    }
}
