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
use App\Models\MealTimes;
use Mail;
use App\Models\DefaultMealTime;
use App\Models\HungerCuesTimes;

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

                /* add phone no updated on oct11,2023*/ 

                if(isset($request->phone_no) && !empty($request->phone_no)){
        
                    $validation     =   Validator::make($request->all(),['phone_no' => 'numeric|unique:users','country_code'=>'nullable|digits_between:0,9']);
    
                    if ($validation->fails()) {
    
                        return $this->sendResponsewithoutData(getErrorAsString($validation->errors()), 400);

                    } else {

                        $user->phone_no     =   $request->phone_no;
                    }   
                }
              
                $user->country_code                = ($request->country_code)?$request->country_code:null; 
                 /* add phone no updated on oct11,2023*/ 
                $user->email            = $request->email; 
                $user->password         = Hash::make($request->password);
                $user->device_type      = $request->device_type;
                $user->device_token     = $request->device_token;

                if ($user->save()) {

                    $lastInsertedId     = $user->id;
                    $name               =   "Dear app user";
                    $emailVerifyOtp     = random_code();
                    $otp_expiry_time    = Carbon::now()->addMinutes(10);
                    User::whereId($lastInsertedId)->update(['email_verification_code' => $emailVerifyOtp, 'email_otp_expiry_time' => $otp_expiry_time,'meal_notification'=>1]);

                    /* ADD MEAL TIME IN MEAL TABLE OCT11*/

                    $defaultMealT        =  DefaultMealTime::where('is_active',1)->get();

                    if(isset($defaultMealT) && !empty($defaultMealT)){

                        foreach ($defaultMealT as $mTime) {
    
                            $userMealTime           =   new MealTimes();
                            $userMealTime->time     =   $mTime->time;
                            $userMealTime->user_id  =   $lastInsertedId;
                            $userMealTime->save();
                        }
                    }

                        $userHunderTime         =   new HungerCuesTimes();
                        $userHunderTime->time   =   "120";
                        $userHunderTime->user_id =   $lastInsertedId;
                        $userHunderTime->save();
                            
                    /* ADD MEAL TIME IN MEAL TABLE OCT11*/




                    /* ADD MEAL TIME IN MEAL TABLE OCT11*/ 

                    $emailVerify        = array('otp' => $emailVerifyOtp, 'name' => $name);
                    //update in database
                    //send verify email to user
                    Mail::to($request->email)->send(new NotifyMail($emailVerify));
                    //   if (Mail::failures()) {
                    //      return response()->Fail('Sorry! Please try again latter');
                    // }else{
                    //      return response()->success('Great! Successfully send in your mail');
                    // }
                    $userDetail                           =               User::with('mealTime')->where('id',$lastInsertedId)->first();
                    $hungerCuesTime                       =               HungerCuesTimes::where(['user_id'=>$lastInsertedId,'is_active'=>1])->first();
                    $userDetail['hunger_cues_time']       =               ($hungerCuesTime)?$hungerCuesTime['time']:null;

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
                        // $userDetail             =               User::where('id', $users['id'])->first();

                        $userDetail         = User::with('mealTime')->where('id',$users['id'])->first();

                        if($userDetail->has_email_verified==0){     // send email verification to email

                            $name               =               "Dear app user";
                            $emailVerifyOtp     =                random_code();
                            $otp_expiry_time    =                Carbon::now()->addMinutes(10);
                            User::whereId($userDetail->id)->update(['email_verification_code' => $emailVerifyOtp, 'email_otp_expiry_time' => $otp_expiry_time]);
                            $emailVerify        =               array('otp' => $emailVerifyOtp, 'name' => $name);
                            Mail::to($userDetail->email)->send(new NotifyMail($emailVerify));
                        }

                        // user has hunger_cues_times

                        $hungerCuesTime         =               HungerCuesTimes::where(['user_id'=>$users['id'],'is_active'=>1])->first();
                        $userDetail['hunger_cues_time']         = ($hungerCuesTime)?$hungerCuesTime['time']:null;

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

                    $userDetail                     =   User::with('mealTime')->where('id',$lastInsertedId)->first();
                     // user has hunger_cues_times

                     $hungerCuesTime                =               HungerCuesTimes::where(['user_id'=>$lastInsertedId,'is_active'=>1])->first();
                     $userDetail['hunger_cues_time']         = ($hungerCuesTime)?$hungerCuesTime['time']:null;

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
                            // $userDetail              =                      User::find($lastInsertedId);

                            $userDetail              =                      User::with('mealTime')->where('id',$lastInsertedId)->first();
                            // user has hunger_cues_times
       
                            $hungerCuesTime                =               HungerCuesTimes::where(['user_id'=>$lastInsertedId,'is_active'=>1])->first();
                            $userDetail['hunger_cues_time']         = ($hungerCuesTime)?$hungerCuesTime['time']:null;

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
                            $lastInsertedId         =                       $user->id;

                                 /* ADD MEAL TIME IN MEAL TABLE OCT11*/

                            $defaultMealT           =                       DefaultMealTime::where('is_active',1)->get();
                            if(isset($defaultMealT) && !empty($defaultMealT)){

                                foreach ($defaultMealT as $mTime) {
            
                                    $userMealTime           =   new MealTimes();
                                    $userMealTime->time     =   $mTime->time;
                                    $userMealTime->user_id  =   $lastInsertedId;
                                    $userMealTime->save();
                                }
                            }

                                $userHunderTime         =   new HungerCuesTimes();
                                $userHunderTime->time   =   "120";
                                $userHunderTime->user_id =   $lastInsertedId;
                                $userHunderTime->save();
                                        
                            /* ADD MEAL TIME IN MEAL TABLE OCT11*/
                            
                            // $userDetail              =                       User::where('id', $user->id)->first();

                            $userDetail              =                      User::with('mealTime')->where('id',$lastInsertedId)->first();
                            // user has hunger_cues_times
       
                            $hungerCuesTime         =                       HungerCuesTimes::where(['user_id'=>$lastInsertedId,'is_active'=>1])->first();
                            $userDetail['hunger_cues_time']  = ($hungerCuesTime)?$hungerCuesTime['time']:null;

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
                        // $userDetail                  =                       User::where('id', $user->id)->first();
                        $userDetail                 =                      User::with('mealTime')->where('id',$user->id)->first();
                            // user has hunger_cues_times
                        $hungerCuesTime         =                       HungerCuesTimes::where(['user_id'=>$user->id,'is_active'=>1])->first();
                        $userDetail['hunger_cues_time']  = ($hungerCuesTime)?$hungerCuesTime['time']:null;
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
