<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController;
use App\Mail\NotifyMail;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Mail;
class RegisterController extends BaseController
{
    protected $authService;

    public function __construct(\App\Services\AuthService $authService)
    {
        $this->authService = $authService;
    }

    // *************************REGISTRATION API*********************************
    public function register_user(\App\Http\Requests\Api\Auth\RegisterUserRequest $request)
    {
        try {
            $userDetail = $this->authService->registerUser($request->all());
            return $this->sendResponse($userDetail, "Registered successfully.", 200);
        } catch (\Exception $e) {
            \Log::error('Error in register_user: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $code = $e->getCode() == 400 ? 400 : 500;
            $msg = $code == 400 ? $e->getMessage() : 'An unexpected error occurred. Please try again.';
            return $this->sendError($msg, [], $code);
        }
    }
    #_____________________________________________   E N D   S I G N U P  _____________________________________________________#

    #_________________________________________________ L O G I N    A P I  ____________________________________________________#
    public function login_user(\App\Http\Requests\Api\Auth\LoginUserRequest $request)
    {
        try {
            $userDetail = $this->authService->loginUser(
                $request->only('email', 'password'), 
                $request->only('device_type', 'device_token')
            );
            return $this->sendResponse($userDetail, "Login successfully.", 200);
        } catch (\Exception $e) {
            \Log::error('Error in login_user: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $code = $e->getCode() == 400 ? 400 : 500;
            $msg = $code == 400 ? $e->getMessage() : 'An unexpected error occurred. Please try again.';
            return $this->sendError($msg, [], $code);
        }
    }
    #_____________________________________________   E N D    L O G I N  ________________________________________________________#

    #______________________________________________   S O C I A L     L O G I N  ________________________________________________#
    public function social_login(\App\Http\Requests\Api\Auth\SocialLoginRequest $request)
    {
        try {
            $userDetail = $this->authService->socialLogin($request->all());
            return $this->sendResponse($userDetail, "Login successfully.", 200);
        } catch (\Exception $e) {
            \Log::error('Error in social_login: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $code = $e->getCode() == 400 ? 400 : 500;
            $msg = $code == 400 ? $e->getMessage() : 'An unexpected error occurred. Please try again.';
            return $this->sendError($msg, [], $code);
        }
    }
    #______________________________________________        E N D        ________________________________________________________ #

}
