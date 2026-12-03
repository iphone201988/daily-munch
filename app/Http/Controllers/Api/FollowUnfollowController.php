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
    protected $followService;

    public function __construct(\App\Services\FollowService $followService)
    {
        $this->followService = $followService;
    }
    // FOLLOW/UNFOLLOW

    public function followUnfollow(\App\Http\Requests\Api\FollowUnfollowRequest $request)
    {
        try {
            $result = $this->followService->followUnfollow($request->followed_user_id, Auth::id(), Auth::user()->name);

            if ($result['notification_data']) {
                $nd = $result['notification_data'];
                $this->sendNotification($nd['id'], $nd['user_id'], $nd['message'], $nd['type']);
            }

            return $this->sendResponse($result['data'], $result['message'], 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('FollowUnfollowController error', ['error' => $e->getMessage()]);
            return $this->sendError($e->getMessage(), [], 400);
        }
    }



    #_____________________________________ G E T      F O L L O W E R S /  F O L L O W I N G S______________________________________#
    public function followersFollowing(Request $request)
    {
        $validator                  =               Validator::make($request->all, (['type' => 'required']));
    }
    #_____________________________________ G E T      F O L L O W E R S /  F O L L O W I N G S______________________________________#

    #____________________________________ A C C E P T        R E J E C T    F R I E N D     R E Q U E S T ______________________________#
    public function acceptDeclineFollowRequest(\App\Http\Requests\Api\AcceptDeclineFollowRequest $request)
    {
        try {
            $result = $this->followService->acceptDeclineFollowRequest(
                $request->follower_id,
                $request->notification_id,
                $request->is_accept,
                Auth::id(),
                Auth::user()->name
            );

            foreach ($result['notifications'] as $nd) {
                $this->sendNotification($nd['id'], $nd['user_id'], $nd['message'], $nd['type']);
            }

            return $this->sendResponsewithoutData($result['message'], 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('FollowUnfollowController error', ['error' => $e->getMessage()]);
            return $this->sendError($e->getMessage(), [], 400);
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
