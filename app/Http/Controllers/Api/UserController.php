<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\BaseController;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Follow;
use Exception;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;
use PhpParser\Node\Stmt\Catch_;
use App\Models\HungerCuesTimes;
use App\Models\DefaultMealTime;
use App\Models\MealTimes;
use Illuminate\Support\Facades\DB;

class UserController extends BaseController
{
    //

    #____________________________ L O G O U T       A P I ______________________________________#
    public function userLogout(Request $request)
    {
        try {
            if (Auth::check()) {
                $token = Auth::user()->token();
                $token->revoke();
                return $this->sendResponsewithoutData('User logout successfully!', 200);
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #____________________________ L O G O U T       A P I ______________________________________#

    #_____________________________ D E L E T E     U S E R  ____________________________________#

    public function deleteAccount(Request $request)
    {
        try {
            if (Auth::check()) {
                $myuser_id                  =                Auth::id();
                $hasDeleted                 =                User::find($myuser_id)->delete();
                if($hasDeleted){
                    Auth::user()->token()->revoke();
                    return $this->sendResponsewithoutData("User Deleted Successfully!", 200);
                }else{
                    return $this->sendResponsewithoutData("User not Deleted!", 400);
                }
                //udpate is_active status
            } else {
                return $this->sendError('api.something_went_wrong', [], 400);
            }
        } catch (Exception $e) {
           
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #______________________________ D E L E T E    U S E R   ___________________________________#

    #_____________________________ U P D A T E      P R O F I L E  _______________________________#
    public function updateProfile(Request $request)
    {
        try {
            $user_id                     =               Auth::id();
            $user                        =               User::where('id', $user_id)->first();
            if (isset($request->name) && !empty($request->name)) {

                $user->name              =               $request->name;
            }
            if (isset($request->username) && !empty($request->username)) {
                // check username is already exist or not
                $isUsernameExist         =              User::where('username', '=', $request->username)->where('id', '!=', $user_id)->count();
                if ($isUsernameExist > 0) {
                    return $this->sendError("Username Already Exist!", [], 400);
                } else {
                    $user->username      =              $request->username;
                }
            }

            if (isset($request->biography) && !empty($request->biography)) {

                $user->biography         =              $request->biography;
            }

            if ($request->hasFile('profile')) {
                $validator               =               Validator::make($request->all(), [
                    'profile' => 'required|image|mimes:jpeg,png,jpg,gif,svg'
                ]);
                if ($validator->fails()) {
                    return $this->sendError(getErrorAsString($validator->errors()), [], 400);
                }
                $image                   =               uploads($request->file('profile'), 'users/profile/');
                $user->profile           =               $image;
            }

            if (isset($request->post_comment_permission) && !empty($request->post_comment_permission)) {

                $user->post_comment_permission =          $request->post_comment_permission;

            }

            if (isset($request->post_like_permission) && !empty($request->post_like_permission)) {
                $user->post_like_permission =             $request->post_like_permission;
            }
            if (isset($request->account_type) && !empty($request->account_type)) {
                $user->account_type       =                 $request->account_type;
            }


            if (isset($request->is_see_public_post) && !empty($request->is_see_public_post)) {
                $user->is_see_public_post =                  $request->is_see_public_post;
            }

            if (isset($request->is_hide_friend_activity) && !empty($request->is_hide_friend_activity)) {
                $user->is_hide_friend_activity  =           $request->is_hide_friend_activity;
            }

            if (isset($request->undiscoverable) && !empty($request->undiscoverable)) {
                $user->undiscoverable           =           $request->undiscoverable;
            }

            /*  NEW UPDATE ADD ON OCT,2023*/ 
            if(isset($request->phone_no) && !empty($request->phone_no)){
        
                $validation     =   Validator::make($request->all(),['phone_no' => 'numeric|digits:10|unique:users,phone_no,'.$user_id]);

                if ($validation->fails()) {

                    return $this->sendResponsewithoutData(getErrorAsString($validation->errors()), 400);

                } else {

                    $user->phone_no     =   $request->phone_no;
                }
            }

            if(isset($request->country_code) && !empty($request->country_code)){

                $validation     =   Validator::make($request->all(),['country_code'=>'nullable|digits_between:0,9']);

                if ($validation->fails()) {

                    return $this->sendResponsewithoutData(getErrorAsString($validation->errors()), 400);

                } else {

                    $user->country_code                =   $request->country_code;
                }
            }

            /*  NEW UPDATE ADD ON OCT,2023*/ 


            if ($user->save()) {
                //update profile with 1
                User::where('id', $user_id)->update(['Is_profile_completed' => 1]);
            }

            $user                       =                      User::with('mealTime')->where('id',$user->id)->first();
            // user has hunger_cues_times
            $hungerCuesTime             =                       HungerCuesTimes::where(['user_id'=>$user->id,'is_active'=>1])->first();
            $user['hunger_cues_time']   =                       ($hungerCuesTime)?$hungerCuesTime['time']:null;  
            // $user                    =              User::where('id', $user_id)->first();
            return $this->sendResponse($user, "Profile Updated!", 200);
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #_____________________________ U P D A T E      P R O F I L E  _______________________________#


    #___________________________________  G E T     P R O F I L E  _________________________________#
    public function getProfile(Request $request)
    {
        try {
            $validator                          =                     Validator::make($request->all(), ['userid' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {

                $myId                           =                    Auth::id();

                if ($request->userid != $myId) {
                    $user                       =                   User::with('mealTime')->Where(['id' => $request->userid, 'is_active' => 1, 'undiscoverable' => 1])->first();
                } else {

                    $user                           =                   User::with('mealTime')->Where(['id' => $request->userid, 'is_active' => 1])->first();
                }

                if(isset($user) && !empty($user)){

                    $is_follow                      =                  Follow::where(['user_id' => $myId, 'followed_user_id' => $request->userid])->first();
                    
                    if (isset($is_follow) && !empty($is_follow)) {
    
                        $user->is_follow            =               $is_follow->follow_status;
    
                    } else {
    
                        $user->is_follow            =                   0;
                    }
                    // user has hunger_cues_times
                    $hungerCuesTime                 =                       HungerCuesTimes::where(['user_id'=>$request->userid,'is_active'=>1])->first();
                    $user->hunger_cues_time         =                       ($hungerCuesTime)?$hungerCuesTime['time']:null;  
                }



                // $user                    =              User::where('id', $user_id)->first();
                //get total likes
                return $this->sendResponse($user, "User Profile!", 200);
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #___________________________________  G E T     P R O F I L E  _________________________________#


    #__________________________________ G E T      A L L     U S E R  _________________________________#
    public function getAllUsers(Request $request)
    {
        try {
            if (isset($request->limit) && !empty($request->limit)) {
                $limit                      =                   $request->limit;
            } else {
                $limit                      =                   10;
            }
            $myuser_id                      =                   Auth::id();
            // \DB::enableQueryLog(); // Enable query log

            $users                          =                   User::select("*")->where('is_active', 1)->where('id', '!=', $myuser_id)->whereNotNull('name')
                ->when($request->has('search'), function ($query) use ($request) {
                   return $query->where('username', 'LIKE', '%' . $request->search . '%');
                }, function ($query) {
                    return  $query->where('account_type', '=', 1);
                })

                // ->when($request->has('search')=="", function ($query) use ($request) {
                //     $query->where('username', 'LIKE', '%' . $request->search . '%');
                // })

                ->where('undiscoverable', 1)  //users should be discoverable
                ->paginate($limit);
                // dd(\DB::getQueryLog()); // Show results of log


            $users->getCollection()->transform(function ($users) {
                $myuser_id              =           Auth::id();

                $is_follow              =           Follow::where(['user_id' => $myuser_id, 'followed_user_id' => $users->id])->first();
                if (isset($is_follow) && !empty($is_follow)) {
                    $users->is_follow   =          $is_follow->follow_status;
                } else {
                    $users->is_follow   =          0;
                }
                return $users;
            });
            return $this->sendResponse($users, "User Profile!", 200);
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #__________________________________ G E T      A L L     U S E R  _________________________________#


    #________________________________  C H A N G E         A C C C O U N T    S E T T I N G  __________________________________#
    public function updateAccountSetting(Request $request)
    {
        try {
            $validator                              =               Validator::make($request->all(), ['is_turn_off_feed' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $myId                                     =        Auth::id();
                if ($request->is_turn_off_feed == 2) {
                    $userSetting                          =        User::find($myId);
                    // dd($userSetting);
                    $userSetting->is_see_public_post      =         2; //2 means not to see the public post
                    $userSetting->account_type            =         2; //2 means private account
                    $userSetting->is_hide_friend_activity =         2; //2 means hide firend activity
                    // $userSetting->undiscoverable          =         2;  //no other can search 
                    if ($userSetting->save()) {
                        return response()->json(['status' => 200, 'message' => "Turn off feed successfully!"], 200);
                    } else {
                        return response()->json(['status' => 400, 'message' => "Not updated!"], 400);
                    }
                } elseif ($request->is_turn_off_feed == 1) {

                    $userSetting                          =        User::find($myId);
                    $userSetting->undiscoverable          =         2;  //no other can search 
                    if ($userSetting->save()) {
                        return response()->json(['status' => 200, 'message' => "Undiscoverable status update successfully!"], 200);
                    } else {
                        return response()->json(['status' => 400, 'message' => "Not updated!"], 400);
                    }
                }
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #________________________________  C H A N G E         A C C C O U N T    S E T T I N G  __________________________________#


    #______________  U P D A T E  N O T I F I C A T I O N ____________#

    public function updateMealNotification(Request $request){

        DB::beginTransaction();
        try {

            $userID         =   Auth::id();
            /*  U P D A T E   T H E   M E A L   N O T I F I C A T I O N   */ 
            if(isset($request->mealNotification)){

                MealTimes::where('user_id',$userID)->delete();

                if($request->mealNotification==1){          //insert new timing

                    if(isset($request->mealTiming) && !empty($request->mealTiming)){

                        $mealTimings         =       explode(",",$request->mealTiming);

                        for ($i=0; $i <count($mealTimings) ; $i++) { 
                            $userMealTime           =   new MealTimes();
                            $userMealTime->time     =   $mealTimings[$i];
                            $userMealTime->user_id  =   $userID;
                            $userMealTime->save();
                        }
                    }
                    else{

                        $defaultMealT           =                       DefaultMealTime::where('is_active',1)->get();
                        if(isset($defaultMealT) && !empty($defaultMealT)){
    
                            foreach ($defaultMealT as $mTime) {
        
                                $userMealTime           =   new MealTimes();
                                $userMealTime->time     =   $mTime->time;
                                $userMealTime->user_id  =   $userID;
                                $userMealTime->save();
                            }
                        }
                    }
                    // update in user table
                      $userDetail                   =       User::find($userID);
                      $userDetail->meal_notification=       1;
                      $userDetail->save();
                }else{

                    $userDetail                   =       User::find($userID);
                    $userDetail->meal_notification=       0;
                    $userDetail->save();
                }
                DB::commit();
            }

            /*  U P D A T E   T H E   M E A L   N O T I F I C A T I O N   */ 

            /*  U P D A T E   T H E   H U N G E R       C U E S     N O T I F I C A T I O N   */ 

            if(isset($request->hunger_cues_notification)){

                if($request->hunger_cues_notification==1){  // for enable notification

                    if($request->hunger_cues_time){     // if time coming update with new time

                        $cuesTime           =          HungerCuesTimes::firstOrNew(['user_id' => $userID]);
                        $cuesTime->time     =          $request->hunger_cues_time;
                        $cuesTime->save();

                    }else{                              //set default time

                        $cuesTime           =          HungerCuesTimes::firstOrNew(['user_id' => $userID]);
                        $cuesTime->time     =          "120";
                        $cuesTime->save();
                    }

                    $userDetail                         =       User::find($userID);
                    $userDetail->hunger_cues_notification=       1;
                    $userDetail->save();

                }else{  // for disable notification

                    $cuesTime                           =          HungerCuesTimes::where(['user_id' => $userID])->delete();
                    $userDetail                         =       User::find($userID);
                    $userDetail->hunger_cues_notification=       0;
                    $userDetail->save();
                }

                DB::commit();
            }

            // update successfully 

            $userDetail                           =               User::with('mealTime')->where('id',$userID)->first();
            $hungerCuesTime                       =               HungerCuesTimes::where(['user_id'=>$userID,'is_active'=>1])->first();
            $userDetail['hunger_cues_time']       =               ($hungerCuesTime)?$hungerCuesTime['time']:null;
            return $this->sendResponse($userDetail, "updated successfully.", 200);
        } catch (Exception $e) {
            DB::rollback();
            return $this->sendError($e->getMessage(), [], 400);
        }
    }

    
    #______________  U P D A T E  N O T I F I C A T I O N ____________#



}
