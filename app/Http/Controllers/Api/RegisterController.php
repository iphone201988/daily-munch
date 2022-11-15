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
    // *************************REGISTRATION API*********************************
    public function register_user(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'unique:users,email',
                'password' => 'required|min:8',
                'device_type' => 'required|integer|between:1,2',
                'device_token' => 'required']);
            if($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            }else {
                $user = new User;
                $user->email            = $request->email; 
                $user->password         = Hash::make($request->password);
                $user->device_type      = $request->device_type;
                $user->device_token     = $request->device_token;
                if ($user->save()) {
                    $lastInsertedId     = $user->id;
                    $name               =   "Dear app user";
                    $emailVerifyOtp     = random_code();
                    $otp_expiry_time    = Carbon::now()->addMinutes(10);
                    User::whereId($lastInsertedId)->update(['email_verification_code' => $emailVerifyOtp, 'email_otp_expiry_time' => $otp_expiry_time]);
                    $emailVerify        = array('otp' => $emailVerifyOtp, 'name' => $name);
                    //update in database
                    //send verify email to user
                    // Mail::to($request->email)->send(new NotifyMail($emailVerify));

                    //   if (Mail::failures()) {
                    //      return response()->Fail('Sorry! Please try again latter');
                    // }else{
                    //      return response()->success('Great! Successfully send in your mail');
                    // }
                    $userDetail         = User::find($lastInsertedId);
                    $token              = $user->createToken(env('PASSPORT_SECURITY_TOKEN'))->accessToken;
                    $userDetail->token  = $token;
                    return $this->sendResponse($userDetail, "Registered successfully.", 200);
                } else {
                    return $this->sendError("Something went wrong, Please try it again.", [], 400);
                }
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #_____________________________________________   E N D   S I G N U P  _____________________________________________________#

    #_________________________________________________ L O G I N    A P I  ____________________________________________________#
    public function login_user(Request $request)
    {
        try {
            $validator                      =               Validator::make($request->all(), [
                                                                                            'email' => 'required|email',
                                                                                            'password' => 'required|min:8',
                                                                                            'device_type' => 'required|integer|between:1,2',
                                                                                            'device_token' => 'required']);
            if($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            }else {
                if (auth()->attempt(['email' => $request->email, 'password' => $request->password])) {

                    $users                  =               auth()->user();
                    if($users->is_active==0 || $users->is_active==2 ){  //inactive or deleted
                        return $this->sendError("User not active or deleted!", [], 400);
                    }else{
                        $users                  =               auth()->user();




                        
                        $user                   =               User::find($users['id']);
                        $user->device_type      =               $request->device_type;
                        $user->device_token     =               $request->device_token;
                        $user->login_type       =               1;
                        $user->save();
                        $userDetail             =               User::where('id', $users['id'])->first();
                        if($userDetail->has_email_verified==0){     // send email verification to email
                            $name               =               "Dear app user";
                            $emailVerifyOtp     =                random_code();
                            $otp_expiry_time    =                Carbon::now()->addMinutes(10);
                            User::whereId($userDetail->id)->update(['email_verification_code' => $emailVerifyOtp, 'email_otp_expiry_time' => $otp_expiry_time]);
                            $emailVerify        =               array('otp' => $emailVerifyOtp, 'name' => $name);
                            Mail::to($userDetail->email)->send(new NotifyMail($emailVerify));
                        }
                        //check email is verified or not
                        $userDetail['token']    =               $user->createToken(env('PASSPORT_SECURITY_TOKEN'))->accessToken;
                        return $this->sendResponse($userDetail, "Login successfully.", 200);
                    }
                }else{
                    return $this->sendError("Email or  password is incorrect!", [], 400);
                }
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #_____________________________________________   E N D    L O G I N  ________________________________________________________#

    #______________________________________________   S O C I A L     L O G I N  ________________________________________________#
    public function social_login(Request $request)
    {
        try {
            $validator                              =                       Validator::make($request->all(), [
                                                                                                'social_id' => 'required|min:10',
                                                                                                'device_type' => 'required|integer|between:1,2',
                                                                                                'device_token' => 'required',
                                                                                                'login_type' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            }
            $checksocialId                          =                       User::where('social_id', $request->social_id)->first();
            if(isset($checksocialId) && !empty($checksocialId)) {
                if($checksocialId['is_active'] != 1) {
                    return $this->sendError("Your account is not active or deleted!", [], 400);
                }else {
                    //update
                    $checksocialId->device_type     =                       $request->device_type;
                    $checksocialId->device_token    =                       $request->device_token;
                    $checksocialId->login_type      =                       $request->login_type;
                    if ($request->has('email')) {
                        $checksocialId->email       =                       $request->email;
                    }
                    if(empty($checksocialId->name) && $checksocialId->name==null){  // check name is empty or not in table
                        if(isset($request->name)  && !empty($request->name)){
                            $checksocialId->name    =                       $request->name;
                        }
                    }
                    if ($checksocialId->save()) {
                        $lastInsertedId             =                       $checksocialId->id;
                    }
                    $userDetail                     =                       User::find($lastInsertedId);
                    $userDetail->token              =                       $checksocialId->createToken(env('PASSPORT_SECURITY_TOKEN'))->accessToken;
                    return $this->sendResponse($userDetail, "Login successfully.", 200);
                }
            }else{
                if($request->has('email')) {                                //check if email id is coming then check email in database
                    $checkEmail                      =                      User::where('email', $request->email)->first();
                    if (isset($checkEmail) && !empty($checkEmail)) {
                        if ($checkEmail['is_active'] != 1) {
                            return $this->sendError("User not active or deleted!", [], 400);
                        } else {
                            //udpate name if name is empty  in database
                            if(empty($checkEmail->name) && $checkEmail->name==null){
                                if(isset($request->name)  && !empty($request->name)){
                                    $checkEmail->name =                     $request->name;
                                }
                            }
                            $checkEmail->social_id   =                      $request->social_id;
                            $checkEmail->device_type =                      $request->device_type;
                            $checkEmail->device_token=                      $request->device_token;
                            $checkEmail->login_type  =                      $request->login_type;
                            if ($checkEmail->save()) {
                                $lastInsertedId      =                      $checkEmail->id;
                            }
                            $userDetail              =                      User::find($lastInsertedId);
                            $token                   =                      $userDetail->createToken(env('PASSPORT_SECURITY_TOKEN'))->accessToken;
                            $userDetail->token       =                      $token;
                            return $this->sendResponse($userDetail, "Login successfully.", 200);
                        }
                    } else { //insert with new record
                        $user                        =                       new User;
                        $user->social_id             =                       $request->social_id;
                        $user->device_type           =                       $request->device_type;
                        $user->device_token          =                       $request->device_token;
                        $user->login_type            =                        $request->login_type;
                        $user->account_created_type  =                       2;
                        $user->has_email_verified    =                       1;
                        if ($request->has('name')) {
                            $user->name              =                       $request->name;
                        }
                        if($user->save()){
                            $userDetail              =                       User::where('id', $user->id)->first();
                            // $userDetail                    =        User::find($user->id);
                            $userDetail->token       =                       $userDetail->createToken(env('PASSPORT_SECURITY_TOKEN'))->accessToken;
                            return $this->sendResponse($userDetail, "Login successfully.", 200);
                        }else{
                            return $this->sendError("Something went wrong!", [], 400);
                        }
                    }
                } else {                                                     // insert social id
                    $user                            =                        new User;
                    $user->social_id                 =                        $request->social_id;
                    $user->device_type               =                        $request->device_type;
                    $user->device_token              =                        $request->device_token;
                    $user->login_type                =                        $request->login_type;
                    $user->account_created_type      =                        2;
                    $user->has_email_verified        =                        1;
                    if ($request->has('name')) {
                        $user->name                  =                        $request->name;
                    }
                    if($user->save()){
                        $userDetail                  =                       User::where('id', $user->id)->first();
                        // $userDetail                       =        User::find($user->id);
                        $userDetail->token           =                       $userDetail->createToken(env('PASSPORT_SECURITY_TOKEN'))->accessToken;
                        return $this->sendResponse($userDetail, "Login successfully.", 200);
                    }
                }
            }
        } catch (Exception $message) {
            return $this->sendError($message->getMessage(), [], 400);
        }
    }
    #______________________________________________        E N D        ________________________________________________________ #

}
