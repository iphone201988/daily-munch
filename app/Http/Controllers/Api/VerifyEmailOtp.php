<?php

namespace App\Http\Controllers\Api;

use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class VerifyEmailOtp extends BaseController
{
    private OtpService $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    public function verify_otp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|integer|between:1,2',
            'otp'  => 'required_if:type,1',
        ]);

        if ($validator->fails()) {
            return $this->sendError(getErrorAsString($validator->errors()), [], 400);
        }

        try {
            $result = $this->otpService->handleEmailVerification(
                Auth::id(),
                (int) $request->type,
                $request->otp
            );

            return response()->json($result, $result['status']);
        } catch (\Exception $e) {
            return $this->handleException($e, 'VerifyEmailOtp::verify_otp failed');
        }
    }

    public function forgot_password(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type'     => 'required|integer|between:1,3',
            'email'    => 'required|email',
            'password' => 'required_if:type,3|min:8',
        ]);

        if ($validator->fails()) {
            return $this->sendError(getErrorAsString($validator->errors()), [], 400);
        }

        try {
            $result = $this->otpService->handleForgotPassword(
                $request->email,
                (int) $request->type,
                $request->otp,
                $request->password
            );

            return response()->json($result, $result['status']);
        } catch (\Exception $e) {
            return $this->handleException($e, 'VerifyEmailOtp::forgot_password failed');
        }
    }
}
