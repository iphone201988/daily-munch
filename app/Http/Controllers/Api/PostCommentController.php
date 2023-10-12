<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Post;
use App\Models\Post_like;
use App\Models\User;
use App\Models\Notification;
use Exception;
use App\Models\Post_comments;
use App\Http\Controllers\Api\BaseController;

class PostCommentController extends BaseController
{
    //
    #_______________________________________ C O M M E N T    O N   P O S T _______________________________________________#

    public function commentOnPost(Request $request)
    {
        try {
            $validator                  =              Validator::make($request->all(), ['post_id' => 'required', 'comment' => 'required', 'comment_type' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $myId                   =              Auth::id();
                //CHECK POST IS PRESENT OR NOT
                $checkPost              =              Post::where('id', $request->post_id)->first();
             
                if (isset($checkPost) && !empty($checkPost)) {
                   
                    //CHECK POST TYPE BY USERS
                    $postType           =             User::select('id', 'post_comment_permission', 'post_like_permission', 'account_type')->where('id', $checkPost->user_id)->first();
                    if ($postType->id != $myId) {
                        
                        //check account 
                        if ($postType->post_comment_permission == 1) {
                            
                            $postCommment           =       new Post_comments();
                            $postCommment->post_id  =       $request->post_id;
                            $postCommment->comment  =       $request->comment;
                            $postCommment->comment_type =   $request->comment_type;
                            $postCommment->user_id  =       $myId;
                            if ($postCommment->save()) {

                                $pushMessage             =    Auth::user()->name  . " commented on your post!";
                                #SEND NOTIFICATION
                                $notifications           =    new Notification();
                                $notifications->user_id  =    $postType->id;
                                $notifications->by_userid =   $myId;
                                $notifications->message  =    $pushMessage;
                                $notifications->post_comment  = $request->comment;
                                $notifications->notification_type   =   2; //2 for comment type
                                $notifications->specail_id=    $request->post_id; // post id
                                if($notifications->save()){
                                    //send push notification
                                    $this->sendNotification($notifications->id,$checkPost->user_id, $pushMessage,2);
                                }
                                $commentId              =       $postCommment->id;
                                $lastComment            =       $this->totalCommentsLastComment($request->post_id, $myId, $commentId);
                                return $this->sendResponse($lastComment, "Comment on post successfully!", 200);
                            } else {
                                return $this->sendResponse(null, "Comment not posted!", 400);
                            }
                        } else {            //no permission to like
                            return $this->sendResponsewithoutData("Private post, You cannot like this post.", 400);
                        }
                    } else {                                // if my post
                       
                        $postCommment               =       new Post_comments();
                        $postCommment->post_id      =       $request->post_id;
                        $postCommment->comment      =       $request->comment;
                        $postCommment->comment_type =       $request->comment_type;
                        $postCommment->user_id      =       $myId;
                        if ($postCommment->save()) {
                            $commentId              =       $postCommment->id;
                            $lastComment            =       $this->totalCommentsLastComment($request->post_id, $myId, $commentId);
                            return $this->sendResponse($lastComment, "Comment on post successfully!", 200);
                        } else {
                            return $this->sendResponse(null, "Comment not posted!", 400);
                        }
                    }
                } else {
                    return $this->sendResponsewithoutData("Something went wrong!", 400);
                }
            }
        } catch (Exception $e) {
           
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #_______________________________________ C O M M E N T    O N   P O S T _______________________________________________#


    #________________________________________   C H E C K   P O S T  L I K E    A N  D     I S  L I K E D ______________________________#
    public function totalCommentsLastComment($post_id, $myId, $commentid)
    {
        $commentResponse['totalComments']  =    Post_comments::where(['post_id' => $post_id])->count();
        //  $checkLike                      =    Post_comments::where(['post_id' => $post_id, 'user_id' => $myId])->first();
        $checkComment                      =    Post_comments::where(['id' => $commentid])->first();
       
        if (isset($checkComment) && !empty($checkComment)) {
            $userData                                            =   User::select('username','name','profile')->where('id',$checkComment->user_id)->first();
            $commentResponse['last_comment']                     =   $checkComment;
            $commentResponse['last_comment']['name']             =   $userData->name;
            $commentResponse['last_comment']['username']         =   $userData->username;
            $commentResponse['last_comment']['profile']          =   $userData->profile;
        } else {
            $commentResponse['last_comment']    =   null;
        }
        return $commentResponse;
    }
    #________________________________________   C H E C K   P O S T  L I K E    A N  D     I S  L I K E D ______________________________#


    #________________________________________   C H E C K   P O S T  L I K E    A N  D     I S  L I K E D ______________________________#
    public function comments(Request $request)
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
                $all_likes              =           Post_comments::select('post_comments.*', 'u.id as user_id', 'u.name', 'u.username', 'u.profile')->leftjoin('users as u', 'post_comments.user_id', '=', 'u.id')->where('post_comments.post_id', $request->post_id)->orderBy('post_comments.id', 'desc')->paginate($limit);

                $all_likes->getCollection()->transform(function ($all_likes) {
                    $all_likes->timeAgo      =            $all_likes->created_at->diffForHumans();
                    return $all_likes;
                });
               
                return $this->sendResponse($all_likes, "Comments!", 200);
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
        }
    }
    #________________________________________   C H E C K   P O S T  L I K E    A N  D     I S  L I K E D ______________________________#



}
