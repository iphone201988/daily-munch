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
use App\Models\Post_comments;
use App\Http\Controllers\Api\BaseController;

class PostCommentController extends BaseController
{
    //
    #_______________________________________ C O M M E N T    O N   P O S T _______________________________________________#

    public function commentOnPost(Request $request)
    {
        try {
            $validator                  =       Validator::make($request->all(), ['post_id' => 'required', 'comment' => 'required', 'comment_type' => 'required']);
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
                            if ($postCommment->save()) {
                                return $this->sendResponsewithoutData("Comment on post successfully!", 200);
                            } else {
                                return $this->sendResponsewithoutData("Comment not posted!", 400);
                            }
                        } else {            //no permission to like
                            return $this->sendResponsewithoutData("Private post, You cannot like this post.", 400);
                        }
                    } else {                                // if my post
                        $postCommment               =       new Post_comments();
                        $postCommment->post_id      =       $request->post_id;
                        $postCommment->comment      =       $request->comment;
                        $postCommment->comment_type =       $request->comment_type;
                        if ($postCommment->save()) {
                            return $this->sendResponsewithoutData("Comment post successfully!", 200);
                        } else {
                            return $this->sendResponsewithoutData("Comment not posted!", 400);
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
}
