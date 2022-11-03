<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\BaseController;
use App\Models\Notification;
use App\Models\User;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class NotificationController extends BaseController
{
    //
    public function notifications(Request $request)
    {
        try {
            //code...
            if(isset($request->limit) && !empty($request->limit)){
                $limit              =               $request->limit;
            }else {
                $limit              =               20;
            }
            $myId                   =               Auth::id();     
            $notifications         =               Notification::select('notifications.*','u.username','u.name','u.profile')->join('users as u','u.id','=','notifications.by_userid')->where('user_id',$myId)->orderBy('id','desc')->paginate($limit);

            $notifications->getCollection()->transform(function($notifications){
                $notifications->timeAgo                  =          $notifications->created_at->diffForHumans();
                return $notifications;
            });
            return $this->sendResponse($notifications, "Notification!", 200);

        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }

    
}
