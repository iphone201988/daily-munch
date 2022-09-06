<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Api\BaseController;
use Mail;
use App\Mail\NotifyMail;
use App\Mail\ResetPassword;
use Carbon\Carbon;
use phpDocumentor\Reflection\Types\Null_;
use DB;


#__________________________________________  V E R I F Y        E M A I L  _________________________________________________________#
class VerifyEmailOtp extends BaseController
{
    public function verify_otp(Request $request){
        $validator                                      =         Validator::make($request->all(),['type'=>'required|integer|between:1,2']);
        if($validator->fails()){
          return $this->sendError(getErrorAsString($validator->errors()),[],400 );
        }
        if($request->type==1){                                  // email verification opt 
            $user_id                                    =        Auth::id();
            $user                                       =        User::where('id','=',$user_id)->first();
            if(empty($user['email_verification_code'])){
                return $this->sendError(getErrorAsString("Invalid otp!."),[],400 );
            }else{
                $validator                               =         Validator::make($request->all(),['otp'=>'required']);
                if($validator->fails()){
                    return $this->sendError(getErrorAsString($validator->errors()),[],400 );
                }else{
                    $expiryTime                            =      strtotime($user['email_otp_expiry_time']);
                    $currentTime                           =      strtotime(Carbon::now());
                    if($currentTime<$expiryTime ){
                        if($user['email_verification_code']==$request->otp){
                            //update 
                            $user->has_email_verified      =      1;
                            $user->email_verification_code =      null;
                            $user->email_otp_expiry_time   =      null;
                            if($user->save()){
                                return response()->json(['status'=>200,'message'=>"Email Verified!"],200);
                            }
                                else{
                                return response()->json(['status'=>400,'message'=>"Otp expire, please try it again!"],400);
                            }
                        }else{
                            $user->email_verification_code    =      null;
                            $user->email_otp_expiry_time      =      null;
                            return response()->json(['status'=>400,'message'=>"Invalid otp!"],400);
                        }
                    }else{                                       //opt expired
                        $user->email_verification_code    =      null;
                        $user->email_otp_expiry_time      =      null;
                        if($user->save()){
                            return response()->json(['status'=>400,'message'=>"Invalid otp!"],400);
                        }
                    }
                }
            }

        }else{                                                          //resend verify email otp
            $user_id                                   =                Auth::id();
            $user                                      =                User::where('id','=',$user_id)->first();
            $name                                      =                "Dear app user";
            $emailVerifyOtp                            =                random_code();
            $otp_expiry_time                           =                Carbon::now()->addMinutes(10);
            User::whereId($user_id)->update(['email_verification_code' => $emailVerifyOtp, 'email_otp_expiry_time' => $otp_expiry_time]);
            $emailVerify                               =                array('otp' => $emailVerifyOtp, 'name' => $name);
            Mail::to($user->email)->send(new NotifyMail($emailVerify));
            if (Mail::failures()) {
                return $this->sendResponsewithoutData("Failed to send otp on email, Please try it again!",400);
            }else{
                return $this->sendResponsewithoutData("Verification otp send on you email, Please check!",200);
            }
        }
    }

    #______________________________________________  V E R I F Y    E  M  A I  L  ________________________________________________#


    // *************************Forgot API*********************************

    public function forgot_password(Request $request)
    {
        try {
            $validator                                     =               Validator::make($request->all(),['type' => 'required','email' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $user                                      =               User::where('email', '=', $request->email)->first();
                if (isset($user) && !empty($user)) {
                    if($request->type == 1) {                              // To send the otp for forgot password
                            $emailVerifyOtp                 =               random_code();
                            $otp_expiry_time                =               Carbon::now()->addMinutes(10);
                            $emailVerify                    =               array('otp' => $emailVerifyOtp, 'name' => $user->name);
                            $user->password_reset_code      =               $emailVerifyOtp;
                            $user->password_otp_expiry_time  =               $otp_expiry_time;
                            $user->save();
                            DB::table('users')->where('email', $request->email)->limit(1)->update(array('password_reset_code' => $emailVerifyOtp, 'password_otp_expiry_time' => $otp_expiry_time,'password_link_status'=>1));
                            try{
                                Mail::to($request->email)->send(new ResetPassword($emailVerify));
                            }
                            catch(Exception $e){
                                return $this->sendError($e->getMessage(), [], 400);
                                // Never reached
                            }
                            // return response()->json(['status' => 200,'message' => "Password reset otp sent on registerd email!",'data' => $emailVerifyOtp]);
                            return response()->json(['status' => 200,'message' => "Password reset otp sent on registerd email!"]);
    

                    }else if ($request->type == 2) {                        //Match the password verify otp
                        // $email                                 =         $request->email;
                        // $user                                  =         User::where('email','=',$email)->first();
                        if(empty($user['password_reset_code'])){
                            return $this->sendError(getErrorAsString("Invalid otp."),[],400 );
                        }else{
                        
                            $expiryTime                        =        strtotime($user['password_otp_expiry_time']);
                            $currentTime                       =        strtotime(Carbon::now());
                            if($currentTime<$expiryTime ){
                                if($user['password_reset_code']==$request->otp){
                                    //update 
                                    $user->password_link_status=        null;
                                    $user->password_reset_code =        null;
                                    $user->password_otp_expiry_time   = null;
                                    if($user->save()){
                                        return response()->json(['status'=>200,'message'=>"Password Otp Verified!"],200);
                                    }
                                        else{
                                        return response()->json(['status'=>400,'message'=>"Otp expire, please try it again!"],400);
                                    }
                                }else{                                       //opt expired
                                    $user->password_link_status     =      null;
                                    $user->password_reset_code      =      null;
                                    $user->password_link_status     =      null;
                                    if($user->save()){
                                        return response()->json(['status'=>400,'message'=>"Invalid otp!"],400);
                                    }
                                }
                            }else{                                       //opt expired
                                $user->password_link_status     =      null;
                                $user->password_reset_code      =      null;
                                $user->password_link_status     =      null;
                                if($user->save()){
                                    return response()->json(['status'=>400,'message'=>"Invalid otp!"],400);
                                }
                            }
                        }
                    }elseif ($request->type == 3) {
                        $validator                                =         Validator::make($request->all(), ['password' => 'required|min:8']);
                        if ($validator->fails()) {
                            return $this->sendError(getErrorAsString($validator->errors()), [], 400);
                        }else{
                            // $user                                  =      User::where(['email'=>$request->email])->first();
                            $expiryTime                            =      strtotime($user['password_otp_expiry_time']);
                            $currentTime                           =      strtotime(Carbon::now());
                            if(isset($user->password_reset_code) && !empty($user->password_reset_code)){
                                if($currentTime<$expiryTime ){
                                    if($user->password_reset_code==$request->otp){
                                        //update 
                                        $user->password             =      Hash::make($request->password);
                                        $user->password_link_status =      1;
                                        $user->password_reset_code  =      null;
                                        $user->password_otp_expiry_time	=  null;
                                        if($user->save()){
                                            return response()->json(['status'=>200,'message'=>"Password changes successfully!"],200);
                                        }else{
                                            return response()->json(['status'=>400,'message'=>"Otp expire, please try it again!"],400);
                                        }
                                    }
                                }else{                                          //opt expired
                                    $user->password_link_status    =      null;
                                    $user->password_otp_expiry_time=      null;
                                    $user->password_reset_code     =      null;
                                    if($user->save()){
                                        return response()->json(['status'=>400,'message'=>"Invalid otp!"],400);
                                    }
                                }
                            }else {
                                return response()->json(['status'=>400,'message'=>"Please resend the otp!"],400);
                            }
                        }
                    }
                }
                else {
                    return response()->json(['status' => 400,'message' => "Email doesnt Exists!"]);
                }
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    //  ********************************** E N D **********************************




}
