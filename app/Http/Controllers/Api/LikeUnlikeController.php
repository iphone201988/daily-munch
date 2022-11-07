<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Post;
use App\Models\Post_like;
use App\Models\User;
use App\Models\Follow;
use App\Models\Notification;
use Exception;
use App\Http\Controllers\Api\BaseController;
use PhpParser\Node\Stmt\Catch_;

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
                                $likeResponse    =             $this->checkLIkeIsLiked($request->post_id, $myId);
                                // sendResponse
                                return $this->sendResponse($likeResponse, "Post  unlike successfully!", 200);
                                //delete the liked
                            } else {
                                $newPost          =           new Post_like();
                                $newPost->post_id =           $request->post_id;
                                $newPost->user_id =           $myId;
                                if ($newPost->save()) {
                                    //get total like count

                                    $pushMessage             =    Auth::user()->name  . " liked your post!";
                                    #SEND NOTIFICATION
                                    $notifications           =    new Notification();
                                    $notifications->user_id  =    $checkPost->user_id;
                                    $notifications->by_userid =   $myId;
                                    $notifications->message  =    $pushMessage;
                                    $notifications->notification_type   =   1;
                                    if($notifications->save()){
                                        $this->sendNotification($notifications->id,$checkPost->user_id, $pushMessage,1);

                                    }
                                    $likeResponse    =             $this->checkLIkeIsLiked($request->post_id, $myId);
                                    return $this->sendResponse($likeResponse, "Post  like successfully!", 200);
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
                            $likeResponse    =             $this->checkLIkeIsLiked($request->post_id, $myId);

                            return $this->sendResponse($likeResponse, "Post  unlike successfully!", 200);
                            //delete the liked
                        } else {
                            $newPost          =           new Post_like();
                            $newPost->post_id =           $request->post_id;
                            $newPost->user_id =           $myId;
                            if ($newPost->save()) {
                                $likeResponse    =             $this->checkLIkeIsLiked($request->post_id, $myId);

                                // sendResponse
                                return $this->sendResponse($likeResponse, "Post  like successfully!", 200);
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


    #________________________________________   C H E C K   P O S T  L I K E    A N  D     I S  L I K E D ______________________________#
    public function checkLIkeIsLiked($post_id, $myId)
    {
        $totalLiked                            =            Post_like::where(['post_id' => $post_id])->count();
        $likeResponse['totalLiked']            =            $totalLiked;
        $checkLike                             =            Post_like::where(['post_id' => $post_id, 'user_id' => $myId])->first();
        if (isset($checkLike) && !empty($checkLike)) {
            $likeResponse['is_liked']          =            1;
        } else {
            $likeResponse['is_liked']          =            0;
        }
        //send liked message
        $lastest_like                          =            Post_like::select('users.username')->leftJoin('users', 'post_likes.user_id', '=', 'users.id')->where('post_id', '=', $post_id)->latest("post_likes.id")->first();

        if ($totalLiked == 0) {
            $likeResponse['liked_message']     =           "No one liked the post";
        } elseif ($totalLiked == 1) {
            $likeResponse['liked_message']     =           "liked by " . $lastest_like->username;
        } else {
            $likeResponse['liked_message']     =            "liked by " . @$lastest_like->username ." ". "and " .  $totalLiked - 1  . " others.";
        }
        return $likeResponse;
    }
    #________________________________________   C H E C K   P O S T  L I K E    A N  D     I S  L I K E D ______________________________#



    #_______________________________________  G E T     L I K E S   ______________________________________________________#
    public function likes(Request $request)
    {

        try {
            $validator                   =             Validator::make($request->all(), ['post_id' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {

                if (isset($request->limit) && !empty($request->limit)) {
                    $limit              =               $request->limit;
                } else {
                    $limit              =               20;
                }
                $all_likes              =           Post_like::select('post_likes.*', 'u.id as user_id', 'u.name', 'u.username', 'u.profile')->leftjoin('users as u', 'post_likes.user_id', '=', 'u.id')->where('post_likes.post_id', $request->post_id)->orderBy('post_likes.id', 'desc')->paginate($limit);

                $all_likes->getCollection()->transform(function ($all_likes) {
                    $myId                   =               Auth::id();

                    $is_follow                     =            Follow::where(['user_id' => $myId, 'followed_user_id' => $all_likes->user_id])->first();
                    if (isset($is_follow) && !empty($is_follow)) {
                        $all_likes->is_follow       =            $is_follow->follow_status;
                    } else {
                        $all_likes->is_follow       =            0;
                    }
                    return $all_likes;
                });
                return $this->sendResponse($all_likes, "Likes!", 200);
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #_______________________________________  G E T     L I K E S   ______________________________________________________#





}
