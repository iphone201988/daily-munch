<?php

namespace App\Http\Controllers\Api;

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Post;
use App\Models\Post_like;
use App\Models\Post_comments;
use App\Models\User;
use App\Models\Follow;
use Exception;
use App\Models\Feeling;
use App\Http\Controllers\Api\BaseController;
use PhpParser\Node\Stmt\Catch_;
use DB;

class FriendPostController extends BaseController
{
    //

    public function friendsPost(Request $request)
    {
        $limit                  =       20;
        if (isset($request->limit) && !empty($request->limit)) {
            $limit              =       $request->limit;
        }
        $myId                   =       Auth::id();
        if (isset($request->search) && !empty($request->search)) {
            $followerFollowings =       $this->followerFollowings($myId,$request->search,$limit);
            
            if($followerFollowings['status']==200){

                return response()->json(['message' => $followerFollowings['message'],'followerFollowings' => $followerFollowings['data'] ,'friendsPost'=>null], 200);
           
            }else{
                return $this->sendError($followerFollowings['message'], [], 400);
            }
            return $this->sendResponse($followerFollowings['data'], "Friends Post!", 200);
        } else {
            $friendsPost        =       $this->friendPosts($myId,$request->search,$limit);
            if($friendsPost['status']==200){
                return response()->json(['message' => $friendsPost['message'],'followerFollowings' => null ,'friendsPost'=>$friendsPost['data']], 200);
            }else{
                return $this->sendError($friendsPost['message'], [], 400);
            }
        }
    }

    // #________________________________  G E T        F R I E N D S          P O S T ______________________________________________#
    public function friendPosts($myId, $limit)
    {
        try {

            $friendPosts                    =       Post::join('follows', 'follows.followed_user_id', '=', 'posts.user_id')
                                                    ->join('users', 'users.id', '=', 'posts.user_id')
                                                    ->where('follows.user_id', $myId)
                                                    ->where('follows.follow_status', 1)   // they should be friends not request 
                                                    // ->where('users.account_type', 1)     //account shoulf be public
                                                    ->where('users.is_hide_friend_activity',1)
                                                    ->where('users.undiscoverable',1)
                                                    ->where('posts.is_active',1)

                                                    ->with(['post_media', 'post_user' => function ($query) {
                                                        // user_id is required here*
                                                        $query->select(['id', 'name', 'username', 'profile']);
                                                    }])
                                                    ->select('posts.*',)
                                                    ->orderBy('posts.id', 'desc')
                                                    ->paginate($limit);

            $friendPosts->getCollection()->transform(function ($friendPosts) {
            //check feeling before and after
            $myId                           =               Auth::id();
            $is_follow                      =               Follow::where(['user_id' => $myId, 'followed_user_id' => $friendPosts->user_id])->first();
            if (isset($is_follow) && !empty($is_follow)) {
                $friendPosts->is_follow     =               $is_follow->follow_status;
            } else {
                $friendPosts->is_follow     =               0;
            }
            $feeling_before_name             =               Feeling::select('name')->where('id', $friendPosts->feeling_before)->first();
            $feeling_after_name              =               Feeling::select('name')->where('id', $friendPosts->feeling_after)->first();
            if (isset($feeling_before_name) && !empty($feeling_before_name)) {
                $friendPosts->feeling_before_name   =         $feeling_before_name->name;
            } else {
                $friendPosts->feeling_before_name   = null;
            }


            if (isset($feeling_after_name) && !empty($feeling_after_name)) {
                $friendPosts->feeling_after_name    =         $feeling_after_name->name;
            } else {
                $friendPosts->feeling_after_name    =           null;
            }

            //get total likes
            $total_post_likes                       =            Post_like::where('post_id', '=', $friendPosts->id)->count();
            $friendPosts->total_post_likes          =            $total_post_likes;
            // $friendPosts->total_post_likes  =               Post_like::where('post_id', '=', $friendPosts->id)->count();
            //get total comments
            $friendPosts->total_post_comments       =           Post_comments::where('post_id', '=', $friendPosts->id)->count();
            //check is liked or not 
            $is_liked                               =           Post_like::where('post_id', '=', $friendPosts->id)->where('user_id', '=', $myId)->count();
            if ($is_liked > 0) {
                $friendPosts->is_liked              =           1;
            } else {
                $friendPosts->is_liked              =            0;
            }
            $lastest_like                           =            Post_like::select('users.username')->leftJoin('users', 'post_likes.user_id', '=', 'users.id')->where('post_id', '=', $friendPosts->id)->latest("post_likes.id")->first();
            // dd($lastest_like->username);
            if ($total_post_likes == 0) {
                $friendPosts->liked_message         =           "No one liked the post";
            } elseif ($total_post_likes == 1) {
                $friendPosts->liked_message         =           "liked by " . $lastest_like->username;
            } else {
                $friendPosts->liked_message         =            "liked by " . @$lastest_like->username . "and" . $total_post_likes - 1 . "others.";
            }
            //get post user detail

            //get post user detail
            $friendPosts->post_comment_permission  =        $friendPosts->post_comment_permission;
            $friendPosts->post_like_permission     =        $friendPosts->post_like_permission;
            $friendPosts->timeAgo                  =        $friendPosts->created_at->diffForHumans();
            return $friendPosts;
            });
            return array('status'=>200,'message'=>'friends post','data'=>$friendPosts);
        } catch (Exception $e) {
            return array('status'=>400,'message'=>$e->getMessage());
        }
        
    }
    #________________________________  G E T        F R I E N D S          P O S T ______________________________________________#



    #_____________________________  G E T       F O L L O W E R         F O L L O W I N G S ___________________________________#
    public function followerFollowings($myId,$search,$limit)
    {
        try {

            // DB::enableQueryLog(); // Enable query log

            $followerFollowings                 =               Follow::join('users as U', function() {})
                                                                ->whereRaw('(CASE
                                                                        WHEN user_id = ' . $myId . ' THEN followed_user_id = U.id
                                                                        WHEN followed_user_id = ' . $myId . ' THEN user_id = U.id
                                                                        END )' )
                                                                ->select('follows.*','U.name','U.username','U.profile','U.id as uid')
                                                                ->where(function ($query) use ($myId) {
                                                                    $query->where('user_id', "=",  $myId );
                                                                    $query->orWhere('followed_user_id', "=",  $myId);
                                                                })
                                                                ->where('U.username', 'like', "%$search%")
                                                                ->where('follows.follow_status', 1)   // they should be friends not request 
                                                                ->where('U.is_hide_friend_activity',1)
                                                                ->where('U.undiscoverable',1)
                                                                ->groupBy("uid")
                                                                
                                                                ->paginate($limit);
                                                                //  dd(DB::getQueryLog()); // Show results of log

                                                                $followerFollowings->getCollection()->transform(function ($followerFollowings,$myId) {
                                                              

                                                                    //check is following or not

                                                                    $is_follow      =       Follow::where('user_id',$myId)->where('followed_user_id',$followerFollowings->followed_user_id)->first();
                                                                    if(isset($is_follow) && !empty($is_follow)){
                                                                        $followerFollowings->is_follow  =  $is_follow['follow_status'];     
                                                                    }else{
                                                                        $followerFollowings->is_follow  =   0;
                                                                    }
                                                                    $is_following      =       Follow::where('user_id',$followerFollowings->followed_user_id)->where('followed_user_id',$myId)->first();
                                                                    if(isset($is_following) && !empty($is_following)){
                                                                        $followerFollowings->is_following  =  $is_following['follow_status'];     
                                                                    }else{
                                                                        $followerFollowings->is_following  =   0;
                                                                    }

                                                                    return $followerFollowings;
                                                                });

                                                                
          return array('status'=>200,'message'=>'friends post','data'=>$followerFollowings);
        } catch (Exception $e) {
            return array('status'=>400,'message'=>$e->getMessage());
        }
       
                                                            
    }
    #_____________________________  G E T       F O L L O W E R         F O L L O W I N G S ___________________________________#
}
