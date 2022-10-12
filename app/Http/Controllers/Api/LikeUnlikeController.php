<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Post;
use App\Models\Post_like;
use Exception;

class LikeUnlikeController extends Controller
{
    #________________________________ P O S T       L I K E D         U N L I K E D _________________________________________#

    public function likeUnliked(Request $request)
    {
        try {
            $validator              =           Validator::make($request->all(), ['post_id' => 'required']);

            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $myId                   =              Auth::id();
                //CHECK POST IS PRESENT OR NOT
                $checkPost              =              Post::where('id', $request->post_id)->first();
                if (isset($checkPost) && !empty($checkPost)) {
                    $checkLike          =             Post_like::where(['post_id' => $request->post_id, 'user_id' => $myId])->first();
                    if (isset($checkLike) && !empty($checkLike)) {
                        $res            =             Post_like::find($checkLike->id)->delete();
                        return $this->sendResponsewithoutData("Post  unlike successfully!", 200);
                        //delete the liked
                    } else {
                        $newPost          =           new Post_like();
                        $newPost->post_id =         $request->post_id;
                        $newPost->user_id =         $request->user_id;
                        if ($newPost->save()) {
                            return $this->sendResponsewithoutData("Post  like successfully!", 200);
                        } else {
                            return $this->sendResponsewithoutData("Something went wrong,Please try it again.", 400);
                        }
                    }
                } else {
                    return $this->sendResponsewithoutData("Something went wrong!", 200);
                }
                //check like is there or not with same post id
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }

    #________________________________________ P O S T       L I K E D         U N L I K E D ____________________________________________#

    #_______________________________________ C O M M E N T    O N   P O S T _______________________________________________#

    public function commentOnPost(Request $request)
    {
        $validator                      =       Validator::make($request->all(), ['post_id' => 'required']);
        if ($validator->fails()) {
            return $this->sendError(getErrorAsString($validator->errors()), [], 400);
        } else {
            //check post

            # code...
        }
        # code...
    }
    #_______________________________________ C O M M E N T    O N   P O S T _______________________________________________#
}
