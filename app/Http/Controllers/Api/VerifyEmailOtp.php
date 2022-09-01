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
use Carbon\Carbon;
use phpDocumentor\Reflection\Types\Null_;

#__________________________________________  V E R I F Y        E M A I L  _________________________________________________________#
class VerifyEmailOtp extends BaseController
{
    public function verify_otp(Request $request){
        $validator                               =         Validator::make($request->all(),['email_verification_code'=>'required','type'=>'required|integer|between:1,2']);
        if($validator->fails()){
          return $this->sendError(getErrorAsString($validator->errors()),[],400 );
        }

        $user_id                                  =        Auth::id();
        $user                                     =        User::where('id','=',$user_id)->first();
        if(empty($user['email_verification_code'])){
            return $this->sendError(getErrorAsString("Invalid otp."),[],400 );
        }
        if($request->type==1){                            // verify otp
            $expiryTime                            =      strtotime($user['email_otp_expiry_time']);
            $currentTime                           =      strtotime(Carbon::now());
            if($currentTime<$expiryTime ){
                if($user['email_verification_code']==$request->email_verification_code){
                    //update 
                    $user->has_email_verified      =      1;
                    $user->email_verification_code =      null;
                    $user->email_otp_expiry_time   =      null;
                    if($user->save()){
                        return response()->json(['status'=>200,'message'=>"Email Verified!"],200);
                    }
                        else{
                          return response()->json(['status'=>400,'message'=>"Otp expire, please try it again!"],200);
                    }
                }
            }else{      //opt expired
                $user->email_verification_code    =      null;
                $user->email_otp_expiry_time      =      null;
                if($user->save()){
                    return response()->json(['status'=>200,'message'=>"Invalid otp!"],200);
                }
            }

        }else{                  //resend otp

            $name                                 =               "Dear app user";
            $emailVerifyOtp                       =                random_code();
            $otp_expiry_time                      =                Carbon::now()->addMinutes(10);
            User::whereId($user_id)->update(['email_verification_code' => $emailVerifyOtp, 'email_otp_expiry_time' => $otp_expiry_time]);
            $emailVerify                          =               array('otp' => $emailVerifyOtp, 'name' => $name);
            Mail::to($user->email)->send(new NotifyMail($emailVerify));
            if (Mail::failures()) {
                return $this->sendResponsewithoutData("Failed to send otp on email, Please try it again!",400);
            }else{
                return $this->sendResponsewithoutData("Verification otp send on you email, Please check!",200);
            }
        }
    }

    #______________________________________________  V E R I F Y    E  M  A I  L  ________________________________________________#


    #________________________________________________  F O R G O T      E M A I L  __________________________________________#
    public function FunctionName(Type $var = null)
    {
        # code...
    }
    #________________________________________________  F O R G O T      E M A I L  __________________________________________#




}
