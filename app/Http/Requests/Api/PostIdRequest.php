<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class PostIdRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'post_id' => 'required'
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
