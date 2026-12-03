<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class AcceptDeclineFollowRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'follower_id' => 'required|integer',
            'notification_id' => 'required|integer',
            'is_accept' => 'required|integer|in:0,1'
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
