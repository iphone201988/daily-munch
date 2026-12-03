<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SocialLoginRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'social_id' => 'required|min:10',
            'device_type' => 'required|integer|between:1,2',
            'device_token' => 'required',
            'login_type' => 'required'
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
