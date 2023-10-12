<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Api\BaseController;
use App\Models\User;
use App\Models\Follow;
use App\Models\Notification;

class FollowUnfollowController extends BaseController
{
    // FOLLOW/UNFOLLOW

    public function followUnfollow(Request $request)
    {
        try {
            $myid               =       Auth::id();
            $validator          =       Validator::make($request->all(), ['followed_user_id' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $follwedUid     =       $request->followed_user_id;
                $hasFollowed    =       Follow::where(['user_id' => $myid, 'followed_user_id' => $follwedUid])->first();

                if (isset($hasFollowed) && !empty($hasFollowed)) {

                    if ($hasFollowed->follow_status == 1) {
                        $message =       "Unfollowed successfully!";
                    } else {
                        $message =       "Request cancelled successfully!";
                    }
                    //Do unfollow or unsend request
                    if ($hasFollowed->delete()) {
                        $followData =   array('follow_status' => 0);
                        return $this->sendResponse($followData, $message, 200);
                    } else {
                        return $this->sendResponse(null, "Update unsuccessfully!", 200);
                    }
                } else {    // do follow or send request
                    //get user 
                    $userDetail                  =   User::find($follwedUid);
                    $Following                   =   new Follow();
                    $Following->user_id          =   $myid;
                    $Following->followed_user_id =   $follwedUid;
                    if ($userDetail->account_type == 2) {        //Means private to send the request
                        $Following->follow_status =   2;
                        $follow_message          =    "Follow request has been sent!";
                        $notification_type       =     4;       //follow request
                        $pushMessage             =    Auth::user()->name . " sent you a follow request!";
                    } else {
                        $Following->follow_status =   1;
                        $follow_message          =    "Follow Successfully!";
                        $pushMessage             =    Auth::user()->name  . " started following you!";
                        $notification_type       =     3;       //follow
                    }
                    if ($Following->save()) {

                        //get follow detail
                        Notification::where(['user_id'=>$follwedUid,'by_userid'=>$myid,'notification_type'=>$notification_type])->delete();
                        // check if notification is already exist 
                        $followData              =    Follow::select('follow_status')->where('id', $Following->id)->first();
                        $notifications           =    new Notification();
                        $notifications->user_id  =    $follwedUid;
                        $notifications->by_userid =   $myid;
                        $notifications->message  =    $pushMessage;
                        $notifications->notification_type   =   $notification_type;
                        if ($notifications->save()) {
                            $this->sendNotification($notifications->id,$request->followed_user_id, $pushMessage,$notification_type);
                        }

                        return $this->sendResponse($followData, $follow_message, 200);
                    } else {
                        return $this->sendResponse(null, "Not updated!,please try it again!", 400);
                    }
                }
            }
        } catch (Exception $e) {
            return $this->sendError(getErrorAsString($e->getMessage()), [], 400);
        }
    }



    #_____________________________________ G E T      F O L L O W E R S /  F O L L O W I N G S______________________________________#
    public function followersFollowing(Request $request)
    {
        $validator                  =               Validator::make($request->all, (['type' => 'required']));
    }
    #_____________________________________ G E T      F O L L O W E R S /  F O L L O W I N G S______________________________________#

    #____________________________________ A C C E P T        R E J E C T    F R I E N D     R E Q U E S T ______________________________#
    public function acceptDeclineFollowRequest(Request $request)
    {
        try {
            $validator                          =               Validator::make($request->all(), ['follower_id' => 'required', 'notification_id' => 'required', 'is_accept' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $myId                           =               Auth::id();
                $hasRequest                     =               Follow::where(['user_id' => $request->follower_id, 'followed_user_id' => $myId, 'follow_status' => 2])->first();
                if (isset($hasRequest) && !empty($hasRequest)) {

                    //CHECK ACCEPT OR REJECT
                    if ($request->is_accept == 1) {                     //accept
                        $hasRequest->follow_status  =               1;
                        if ($hasRequest->save()) {
                            $hasDeleted             =               Notification::find($request->notification_id)->delete();
                            if ($hasDeleted) {                        // send notification for request accept user
                                $pushMessage                =       Auth::user()->name  . " accepted your follow request!";
                                $notification_type          =        5;
                                $newNotification            =        new Notification();
                                $newNotification->user_id   =        $request->follower_id;
                                $newNotification->by_userid =        $myId;
                                $newNotification->message   =        $pushMessage;
                                $newNotification->notification_type = $notification_type;
                                if ($newNotification->save()) {
                                    $this->sendNotification($newNotification->id,$request->follower_id, $pushMessage,$notification_type);

                                    $follower                =    User::where('id', $request->follower_id)->first();
                                    $pushMessage             =    $follower->name  . " started following you!";
                                    //send push notification according to type
                                    $notifications           =    new Notification();
                                    $notifications->user_id  =    $myId;
                                    $notifications->by_userid =   $request->follower_id;
                                    $notifications->message  =    $pushMessage;
                                    $notifications->notification_type   =   3;
                                    if ($notifications->save()) {
                                        $this->sendNotification($newNotification->id,$request->follower_id, $pushMessage,3);
                                        return $this->sendResponsewithoutData("Follow request accepted!.", 200);
                                    }
                                }
                            }
                            return $this->sendResponsewithoutData("Not update request!.", 400);
                        } else {
                            return $this->sendResponsewithoutData("Not update request!.", 400);
                        }
                    } else {                                           // reject and delete the user from follow table
                        $hasRequest              =               Follow::where(['user_id' => $request->follower_id, 'followed_user_id' => $myId])->delete();
                        if ($hasRequest) {
                            $hasDeleted          =               Notification::find($request->notification_id)->delete();
                            return $this->sendResponsewithoutData("Follow request has beed rejected!.", 200);
                        } else {
                            return $this->sendResponsewithoutData("Request not updated!.", 400);
                        }
                    }
                    //update the request and delete the old notification and send new to follower and following user
                } else {
                    return $this->sendResponsewithoutData("Invalid data!.", 400);
                }
            }
            # code...
        } catch (Exception $e) {
            return $this->sendError(getErrorAsString($e->getMessage()), [], 400);
        }
    }
    #____________________________________ A C C E P T        R E J E C T    F R I E N D     R E Q U E S T ______________________________#


    #____________________________ SEND NOTIFICATION ____________________________________#
    // public function sendNotification($notificationsId,$follwedUid, $pushMessage,$notification_type)
    // {
    //     $getNotification        =    Notification::where('id',$notificationsId)->first();
    //     $followedUser           =     User::select('device_type', 'name', 'profile', 'device_token')->where('id', $follwedUid)->first();
    //     if (isset($followedUser) && !empty($followedUser)) {
    //         if ($followedUser->device_type == 1 && $followedUser->device_token != null) {      //IOS USERS
    //             IosPush($followedUser->device_token, $pushMessage, $notification_type,$getNotification);
    //         } else {                                  //ANDROID USER
    //             androidPushNotification($followedUser->device_token, $pushMessage,$notification_type,$getNotification);
    //         }
    //     }
    //     # code...
    // }
    // #__________________________________ E N D  _________________________________________#
}
