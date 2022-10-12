<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Post;
use App\Models\Post_like;
use App\Models\User;
use Exception;
use App\Http\Controllers\Api\BaseController;

class LikeUnlikeController extends BaseController
{
    #________________________________ P O S T       L I K E D         U N L I K E D _________________________________________#

    public function likeUnliked(Request $request)
    {
        try {
            $validator                   =             Validator::make($request->all(), ['post_id' => 'required']);

            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $myId                   =              Auth::id();
                //CHECK POST IS PRESENT OR NOT
                $checkPost              =              Post::where('id', $request->post_id)->first();
                if (isset($checkPost) && !empty($checkPost)) {

                    $likeResponse       =               array();

                    //CHECK POST TYPE BY USERS
                    $postType           =             User::select('id', 'post_comment_permission', 'post_like_permission', 'account_type')->where('id', $checkPost->user_id)->first();
                    // dd($postType);
                    $checkLike          =             Post_like::where(['post_id' => $request->post_id, 'user_id' => $myId])->first();
                    if ($postType->id != $myId) {
                        //check account 
                        if ($postType->post_like_permission == 1) {
                            if (isset($checkLike) && !empty($checkLike)) {
                                $res             =             Post_like::find($checkLike->id)->delete();
                                //get total like count
                                $likeResponse['totalLiked']  =    Post_like::where(['post_id' => $request->post_id])->count();
                                $checkLike                   =    Post_like::where(['post_id' => $request->post_id, 'user_id' => $myId])->first();
                                if (isset($checkLike) && !empty($checkLike)) {
                                    $likeResponse['is_liked'] =  1;
                                } else {
                                    $likeResponse['is_liked'] =  0;
                                }
                                $likeResponse['totalLiked']  =    Post_like::where(['post_id' => $request->post_id])->count();




                                // sendResponse
                                return $this->sendResponsewithoutData("Post  unlike successfully!", 200);
                                //delete the liked
                            } else {
                                $newPost          =           new Post_like();
                                $newPost->post_id =           $request->post_id;
                                $newPost->user_id =           $myId;
                                if ($newPost->save()) {

                                    return $this->sendResponsewithoutData("Post  like successfully!", 200);
                                } else {
                                    return $this->sendResponsewithoutData("Something went wrong,Please try it again.", 400);
                                }
                            }
                        } else {            //no permission to like
                            return $this->sendResponsewithoutData("Private post, You cannot like this post.", 400);
                        }
                    } else {                                // if my post
                        if (isset($checkLike) && !empty($checkLike)) {
                            $res            =             Post_like::find($checkLike->id)->delete();
                            return $this->sendResponsewithoutData("Post  unlike successfully!", 200);
                            //delete the liked
                        } else {
                            $newPost          =           new Post_like();
                            $newPost->post_id =           $request->post_id;
                            $newPost->user_id =           $myId;
                            if ($newPost->save()) {
                                return $this->sendResponsewithoutData("Post  like successfully!", 200);
                            } else {
                                return $this->sendResponsewithoutData("Something went wrong,Please try it again.", 400);
                            }
                        }
                    }
                } else {
                    return $this->sendResponsewithoutData("Something went wrong!", 400);
                }
                //check like is there or not with same post id
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }

    #________________________________________ P O S T       L I K E D         U N L I K E D ____________________________________________#


}
