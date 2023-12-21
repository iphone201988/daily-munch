<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Api\BaseController;
use Exception;
use Illuminate\Support\Facades\Auth;
use App\Models\Feeling;
use App\Models\Follow;
use App\Models\User;
use App\Models\Post;
use App\Models\Post_media;
use App\Models\Post_like;
use App\Models\Post_comments;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class Post_controller extends BaseController
{
    //

    public function sendPostOLD(Request $request)
    {
        try {
            //code...
            $validator                      =       Validator::make($request->all(), ['title' => 'required', 'description' => 'required', 'feeling_before' => 'required', 'feeling_after' => 'required', 'media' => 'required', 'media_type' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                # code...
                $myId                       =               Auth::id();
                $send_post                  =                new Post();
                $send_post->user_id         =                $myId;
                $send_post->title           =                $request->title;
                $send_post->description     =                $request->description;
                $send_post->feeling_before  =                $request->feeling_before;
                $send_post->feeling_after   =                $request->feeling_after;
                if ($send_post->save()) {
                    $post_id                =                $send_post->id;
                    //check media
                    if (isset($request->media) && !empty($request->media)) {
                        $media              =                $request->file('media');
                        $media_type         =                explode(',', $request->media_type);
                        for ($i = 0; $i < count($media); $i++) {
                            // image
                            $media_url      =                uploadPostMedia($media[$i], $media_type[$i]);
                            // print_r($media_url);die;
                            if ($media_url['status'] == 200) {
                                $post_media             =     new Post_media();
                                //upload media and save in post table
                                $post_media->post_id    =     $post_id;
                                $post_media->media_type =     $media_type[$i];
                                $post_media->media_url  =     $media_url['message'];
                                $post_media->save();
                            }
                        }
                    }
                    return $this->sendResponsewithoutData("Post  uploaded successfully!", 200);
                } else {
                    return $this->sendResponsewithoutData("Post not uploaded successfully!", 400);
                }
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
            //throw $th;
        }
    }

    public function sendPost(Request $request)
    {
        try {
            //code...
            $validator                      =               Validator::make($request->all(), ['feeling_before' => 'required', 'feeling_after' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                if (isset($request->video) && !empty($request->video)) {
                    $validator              =               Validator::make($request->all(), ['thumbnail' => 'required']);
                    if ($validator->fails()) {
                        return $this->sendError(getErrorAsString($validator->errors()), [], 400);
                    }
                }
                $myId                       =                Auth::id();
                $send_post                  =                new Post();
                $send_post->user_id         =                $myId;
                if (isset($request->title)  && !empty($request->title)) {
                    $send_post->title       =                $request->title;
                }

                if (isset($request->description) && !empty($request->description)) {
                    $send_post->description =                $request->description;
                }
                $send_post->feeling_before  =                $request->feeling_before;
                $send_post->feeling_after   =                $request->feeling_after;
                //new update code
                if(isset($request->feeling_before_info) && !empty($request->feeling_before_info)){
                    $send_post->feeling_before_info =        $request->feeling_before_info;
                } 
                if(isset($request->feeling_after_info) && !empty($request->feeling_after_info)){
                    $send_post->feeling_after_info=               $request->feeling_after_info;
                }
                //new code update

                if ($send_post->save()) {
                    $post_id                =                $send_post->id;
                    //check media
                    if (isset($request->media) && !empty($request->media)) {
                        $media              =                $request->file('media');
                        for ($i = 0; $i < count($media); $i++) {
                            // image
                            $media_url                  =              uploadPostMedia($media[$i], 1);
                            if ($media_url['status'] == 200) {
                                $post_media             =               new Post_media();
                                //upload media and save in post table
                                $post_media->post_id    =               $post_id;
                                $post_media->media_type =               1;
                                $post_media->media_url  =               $media_url['message'];
                                $post_media->save();
                            }
                        }
                    }

                    if (isset($request->video) && !empty($request->video)) {
                        $video                          =                $request->file('video');
                        $validator                      =                Validator::make($request->all(), ['thumbnail' => 'required']);
                        $thumbnail                       =               $request->file('thumbnail');
                        for ($i = 0; $i < count($video); $i++) {
                            // image
                            $thumbnailType              =                5;
                            $media_type                 =                2;
                            $media_url                  =                uploadPostMedia($video[$i], $media_type);
                            $thumbnail_url              =                uploadPostMedia($thumbnail[$i], $thumbnailType);
                            // print_r($media_url);die;
                            if ($media_url['status'] == 200 && $thumbnail_url['status'] == 200) {
                                $post_media             =               new Post_media();
                                //upload media and save in post table
                                $post_media->post_id    =               $post_id;
                                $post_media->media_type =               $media_type;
                                $post_media->media_url  =               $media_url['message'];
                                $post_media->media_thumbnail  =         $thumbnail_url['message'];
                                $post_media->save();
                            }
                        }
                    }
                    return $this->sendResponsewithoutData("Post  uploaded successfully!", 200);
                } else {
                    return $this->sendResponsewithoutData("Post not uploaded successfully!", 400);
                }
            }
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), [], 400);
            //throw $th;
        }
    }


    #____________________________ G E T      U S E R S     P O S T   ___________________________________#
    public function getUserPost(Request $request)
    {
        $validator                          =               Validator::make($request->all(), ['userid' => 'required']);
        if ($validator->fails()) {
            return $this->sendError(getErrorAsString($validator->errors()), [], 400);
        } else {
            if (isset($request->limit) && !empty($request->limit)) {
                $limit                      =               $request->limit;
            } else {
                $limit                      =               10;
            }

            $myId                           =               Auth::id();

            // $user_posts                     =               Post::select('posts.*', 'f1.name as feeling_before_name', 'f2.name as feeling_after_name')->join('feelings as f1', 'posts.feeling_before', '=', 'f1.id')->join('feelings as f2', 'posts.feeling_after', '=', 'f2.id')->where('posts.user_id', '=', $request->userid)->where('posts.is_active', '=', 1)->with(['post_media'])->orderBy('id', 'desc')->paginate($limit);
              
            $user_posts                     =               Post::where('user_id', '=', $request->userid)->where('posts.is_active', '=', 1)->with(['post_media'])->orderBy('id', 'desc')->paginate($limit);


            $user_posts->getCollection()->transform(function ($user_posts) {
                //check feeling before and after
                $myId                       =               Auth::id();
                $is_follow                  =               Follow::where(['user_id' => $myId, 'followed_user_id' => $user_posts->user_id])->first();
                if (isset($is_follow) && !empty($is_follow)) {
                    $user_posts->is_follow  =               $is_follow->follow_status;
                } else {
                    $user_posts->is_follow  =               0;
                }
                //get total likes
                $user_posts->total_post_likes  =            Post_like::where('post_id', '=', $user_posts->id)->count();
                //get total comments
                $user_posts->total_post_comments =          Post_comments::where('post_id', '=', $user_posts->id)->count();

                //check is liked or not 
                $is_liked                   =               Post_like::where('post_id', '=', $user_posts->id)->where('user_id', '=', $myId)->count();
                if ($is_liked > 0) {
                    $user_posts->is_liked   =               1;
                } else {
                    $user_posts->is_liked   =               0;
                }


                //get post user detail
                $postUser                             =     User::where('id', $user_posts->user_id)->first();
                $user_posts->post_comment_permission  =     $postUser->post_comment_permission;
                $user_posts->post_like_permission     =     $postUser->post_like_permission;
                $user_posts->timeAgo                  =     $postUser->created_at->diffForHumans();

                return $user_posts;
            });

            return $this->sendResponse($user_posts, "User posts!", 200);
        }
    }
    #___________________________________________ E N D  ________________________________________________#

    #______________________________________ G E T   P O S T     G L O B A L L Y ______________________________#
    public function posts(Request $request)
    {

        if (isset($request->limit) && !empty($request->limit)) {
            $limit                          =           $request->limit;
        } else {
            $limit                          =           10;
        }
        $user                               =           Auth::user();

        $myId                               =           Auth::id();
       // dd($myId);
        $FollowList                         =           Follow::join('users as u', 'follows.followed_user_id', '=', 'u.id')->where(['follows.user_id' => $myId, 'follows.follow_status' => 1, 'u.undiscoverable' => 1, 'is_hide_friend_activity' => 1])->distinct()->pluck('followed_user_id');
      
        // DB::enableQueryLog(); // Enable query log

        // dd($FollowList);

        // if ($user['is_see_public_post'] == 2) {             //private


        if ($user['account_type'] == 2) {    
            
            $all_post                       =           Post::select('posts.*')->join('users', 'posts.user_id', '=', 'users.id')
                
                ->Where(function ($query) use($myId,$FollowList) {
                    $query->WhereIn('users.id', array($myId));
                    $query->orwhereIn('users.id', $FollowList);
                })
                ->where(['posts.is_active' => 1])
                ->with(['post_media', 'post_user' => function ($query) {
                    // user_id is required here*
                    $query->select(['id', 'name', 'username', 'profile']);
                }])->orderBy('posts.id', 'desc')->paginate($limit);
        } else {                                              //public
            $all_post                     =             Post::select('posts.*')->join('users', 'posts.user_id', '=', 'users.id')
                ->where(['posts.is_active' => 1])
                ->whereRaw("(users.id != '" . $myId . "'  and users.is_hide_friend_activity = 1 and users.undiscoverable = 1) or (users.id = '" . $myId . "')")
                ->with(['post_media', 'post_user' => function ($query) {
                    $query->select(['id', 'name', 'username', 'profile']);
                }])->orderBy('posts.id', 'desc')->paginate($limit);
        }


    // dd(DB::getQueryLog()); // Show results of log



        $all_post->getCollection()->transform(function ($all_post) {
            //check feeling before and after
            $myId                          =            Auth::id();
            //****************NEW CHANGES***************
            // $before_feeling                =            Feeling::select('name')->where('id', $all_post->feeling_before)->first();
            // $all_post->feeling_before_name =            $before_feeling->name;
            // $feeling_after                 =            Feeling::select('name')->where('id', $all_post->feeling_after)->first();
            // $all_post->feeling_after_name  =            $feeling_after->name;

            //***********NEW CHANGES*********************
            //check is following or not
            $is_follow                     =            Follow::where(['user_id' => $myId, 'followed_user_id' => $all_post->user_id])->first();
            if (isset($is_follow) && !empty($is_follow)) {
                $all_post->is_follow       =            $is_follow->follow_status;
            } else {
                $all_post->is_follow       =            0;
            }
            $total_post_likes              =            Post_like::where('post_id', '=', $all_post->id)->count();
            $all_post->total_post_likes    =            $total_post_likes;
            $all_post->total_post_comments =            Post_comments::where('post_id', '=', $all_post->id)->count();
            //check is liked or not 
            $is_liked                      =            Post_like::where('post_id', '=', $all_post->id)->where('user_id', '=', $myId)->count();
            if ($is_liked > 0) {
                $all_post->is_liked        =            1;
            } else {
                $all_post->is_liked        =            0;
            }
            //send liked message
            $lastest_like                   =            Post_like::select('users.username')->leftJoin('users', 'post_likes.user_id', '=', 'users.id')->where('post_id', '=', $all_post->id)->latest("post_likes.id")->first();

            if ($total_post_likes == 0) {
                $all_post->liked_message    =           "No one liked the post";
            } elseif ($total_post_likes == 1) {
                $all_post->liked_message    =           "liked by " . $lastest_like->username;
            } else {
                $all_post->liked_message    =            "liked by " . @$lastest_like->username . " and " . $total_post_likes - 1 . " others.";
            }
            //get post user detail
            $postUser                           =       User::where('id', $all_post->user_id)->first();
            $all_post->post_comment_permission  =       $postUser->post_comment_permission;
            $all_post->post_like_permission     =       $postUser->post_like_permission;
            $all_post->timeAgo                  =       $all_post->created_at->diffForHumans();
            return $all_post;
        });
        return $this->sendResponse($all_post, "Posts!.", 200);
        # code...
    }
    #______________________________________ G E T   P O S T     G L O B A L L Y ______________________________#


    #___________________________  G E T    P A R T I C U L A R     P O S T    D E T A I L  ____________________________#
    public function getPostDetail(Request $request)
    {
        try {
            $validator                            =               Validator::make($request->all(), ['post_id' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $all_post                         =           Post::where(['is_active' => 1, 'id' => $request->post_id])->with(['post_media', 'post_user' => function ($query) {
                    // user_id is required here*
                    $query->select(['id', 'name', 'username', 'profile']);
                }])->first();
                // print_r($all_post);die;


                //check feeling before and after
                $myId                          =            Auth::id();
                //*********** NEW CHANGES */
                // $before_feeling                =            Feeling::select('name')->where('id', $all_post->feeling_before)->first();
                // $all_post->feeling_before_name =            $before_feeling->name;
                // $feeling_after                 =            Feeling::select('name')->where('id', $all_post->feeling_after)->first();
                // $all_post->feeling_after_name  =           $feeling_after->name;
                //check is following or not
                /* ************** NEW CHANGES ***********  */
                $is_follow                     =            Follow::where(['user_id' => $myId, 'followed_user_id' => $all_post->user_id])->first();
                if (isset($is_follow) && !empty($is_follow)) {
                    $all_post->is_follow       =            $is_follow->follow_status;
                } else {
                    $all_post->is_follow       =          0;
                }
                $total_post_likes              =               Post_like::where('post_id', '=', $all_post->id)->count();
                $all_post->total_post_likes    =               $total_post_likes;
                //get total comments
                $all_post->total_post_comments =               Post_comments::where('post_id', '=', $all_post->id)->count();

                //check is liked or not 
                $is_liked                      =               Post_like::where('post_id', '=', $all_post->id)->where('user_id', '=', $myId)->count();
                if ($is_liked > 0) {
                    $all_post->is_liked        =               1;
                } else {
                    $all_post->is_liked        =               0;
                }
                $lastest_like                   =            Post_like::select('users.username')->leftJoin('users', 'post_likes.user_id', '=', 'users.id')->where('post_id', '=', $all_post->id)->latest("post_likes.id")->first();
                if ($total_post_likes == 0) {
                    $all_post->liked_message    =           "No one liked the post";
                } elseif ($total_post_likes == 1) {
                    $all_post->liked_message    =           "liked by " . $lastest_like->username;
                } else {
                    $all_post->liked_message    =            "liked by " . @$lastest_like->username . " and " . $total_post_likes - 1 . " others.";
                }
                $post_comments            =          Post_comments::select('post_comments.*', 'users.username', 'users.profile')->join('users', 'post_comments.user_id', '=', 'users.id')->where('post_comments.post_id', '=', $all_post->id)->orderBy('post_comments.id', 'desc')->take(2)->get();
                if (isset($post_comments) && !empty($post_comments)) {
                    for ($i = 0; $i < count($post_comments); $i++) {

                        $post_comments[$i]->timeAgo =        $post_comments[$i]->created_at->diffForHumans();
                    }
                    $all_post->post_comments        =        $post_comments;
                } else {
                    $all_post->post_comments        =        array();
                }
                $postUser                           =          User::where('id', $all_post->user_id)->first();
                $all_post->post_comment_permission  =          $postUser->post_comment_permission;
                $all_post->post_like_permission     =          $postUser->post_like_permission;
                $all_post->timeAgo                  =          $all_post->created_at->diffForHumans();

                return $this->sendResponse($all_post, "Post detail!", 200);
            }
        } catch (Exception $e) {
            return $this->sendError(getErrorAsString($e->getMessage()), [], 400);
        }
    }
    #___________________________  G E T    P A R T I C U L A R     P O S T    D E T A I L  ____________________________#


    #_________________________ utc to local timetimezone _______________________________________#
    public function testDate(Request $request)
    {

        //    $current = Carbon::now();
        //echo $current;die;

        // $current  = "2022-08-30 13:44:33";
        $current = Carbon::parse("2022-10-26 06:14:53");
        echo $current->diffForHumans();
        die;
        $time   = Carbon::parse($current)->timezone('Asia/Kolkata')->diffForHumans();
        echo $time;
        die;
        $check = time_elapsed_string($current);
        echo $check;
        die;
        // $current->setTimezone(new DateTimeZone('America/Denver'));

        // on a date column
        // $time       =   $current->timezone('Asia/Kolkata')->toDateTimeString();

        // Directly on a Carbon instance 
        //  $time   = Carbon::parse($current)->timezone('Asia/Kolkata')->diffForHumans();

        //echo $time;
        //die;

        // echo $current;


        // $now = new DateTime;
        // $ago = new DateTime($datetime);
        // $diff = $now->diff($ago);

        // $diff->w = floor($diff->d / 7);
        // $diff->d -= $diff->w * 7;

        // $string = array(
        //     'y' => 'year',
        //     'm' => 'month',
        //     'w' => 'week',
        //     'd' => 'day',
        //     'h' => 'hour',
        //     'i' => 'minute',
        //     's' => 'second',
        // );
        // foreach ($string as $k => &$v) {
        //     if ($diff->$k) {
        //         $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        //     } else {
        //         unset($string[$k]);
        //     }
        // }

        // if (!$full) $string = array_slice($string, 0, 1);
        // return $string ? implode(', ', $string) . ' ago' : 'just now';

    }


    #_______________________________ D E L E T E       P O S T  __________________________________#
    public function deletePost(Request $request)
    {
        try {
            $validator                         =            Validator::make($request->all(), ['post_id' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $myId                           =           Auth::id();
                //dd($myId);
                $post                           =           Post::where(['id' => $request->post_id, 'is_active' => 1])->first();
                if (isset($post) && !empty($post)) {
                    if ($post->user_id == $myId) {
                        $post->is_active        =       0;
                        if ($post->save()) {
                            return $this->sendResponsewithoutData("Post  deleted successfully!", 200);
                        } else {
                            return $this->sendResponsewithoutData("Post  not deleted!", 400);
                        }
                    } else {
                        return $this->sendResponsewithoutData("You are not authorized to delete the post!", 400);
                    }
                } else {
                    return $this->sendResponsewithoutData("Invalid post!", 400);
                }
            }
        } catch (Exception $e) {
            return $this->sendError(getErrorAsString($e->getMessage()), [], 400);
        }
    }
    #_______________________________ D E L E T E       P O S T  __________________________________#


    #__________________________________ G E T    M Y   A L L      P O S T ________________________________________#
    public function myFoodBlogs(Request $request)
    {
        try {
            $myId                       =               Auth::id();

            $postDates                  =               Post::select(DB::raw("(DATE_FORMAT(created_at, '%Y-%m-%d')) as post_date"))->where(['user_id' => $myId, 'is_active' => 1])->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d')"))->orderBy('post_date', 'desc')->paginate(10);

            $postDates->getCollection()->transform(function ($postDates) {
                $today_date     =   Carbon::now()->format('Y-m-d');
                $myId                                       =               Auth::id();
                /*   NEW CHANGES */


                // $user_posts                                 =               Post::select('posts.*', 'f1.name as feeling_before_name', 'f1.feeling_range as feeling_before_range', 'f2.feeling_range as feeling_after_range', 'f2.name as feeling_after_name')->join('feelings as f1', 'posts.feeling_before', '=', 'f1.id')->join('feelings as f2', 'posts.feeling_after', '=', 'f2.id')->where('posts.user_id', '=', $myId)->where('posts.is_active', '=', 1)->whereDate('posts.created_at', $postDates->post_date)->with(['post_media'])->orderBy('posts.id', 'desc')->get();
                 /*   NEW CHANGES */

                // $user_posts                                 =               Post::where('posts.is_active', '=', 1)->whereDate('posts.created_at', $postDates->post_date)->with(['post_media'])->orderBy('posts.id', 'desc')->get();
                    $user_posts                                 =               Post::where('posts.is_active', '=', 1)->where('user_id','=',$myId)->whereDate('posts.created_at', $postDates->post_date)->with(['post_media'])->orderBy('posts.id', 'desc')->get();
                



                if ($postDates->post_date == $today_date) {
                    $postDates->post_date = "Today";
                }
                for ($i = 0; $i < count($user_posts); $i++) {
                    $user_posts[$i]->total_post_likes       =               Post_like::where('post_id', '=', $user_posts[$i]->id)->count();
                    //get total comments
                    $user_posts[$i]->total_post_comments    =               Post_comments::where('post_id', '=', $user_posts[$i]->id)->count();
                    $is_liked                               =               Post_like::where('post_id', '=', $user_posts[$i]->id)->where('user_id', '=', $myId)->count();
                    if ($is_liked > 0) {
                        $user_posts[$i]->is_liked           =               1;
                    } else {
                        $user_posts[$i]->is_liked           =               0;
                    }
                    $postUser                               =               User::where('id', $myId)->first();
                    $user_posts[$i]->post_comment_permission    =               $postUser->post_comment_permission;
                    $user_posts[$i]->post_like_permission       =               $postUser->post_like_permission;
                    $user_posts[$i]->timeAgo                    =               $postUser->created_at->diffForHumans();
                    # code...
                }
                $postDates->post_data = $user_posts;
                return $postDates;
            });
           // dd(\DB::getQueryLog()); // Show results of log

            return $this->sendResponse($postDates, "Post detail!", 200);
        } catch (Exception $e) {
            return $this->sendError(getErrorAsString($e->getMessage()), [], 400);
        }
    }
    #__________________________________ G E T    M Y   A L L      P O S T ________________________________________#



    #________________________________  E D I T       P O S T    _____________________________________#
    public function editPost(Request $request)
    {
        try {
            $validator                              =               Validator::make($request->all(), ['post_id' => 'required']);
            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            } else {
                $postId                              =               $request->post_id;
                $myId                                =                Auth::id();
                $getPost                             =                Post::find($postId);
                if (isset($getPost) && !empty($getPost)) {

                    if ($getPost->user_id == $myId) {

                        if (isset($request->title)  && !empty($request->title)) {
                            $getPost->title           =                $request->title;
                        }
                        if (isset($request->description) && !empty($request->description)) {
                            $getPost->description     =                $request->description;
                        }
                        if (isset($request->feeling_before) && !empty($request->feeling_before)) {
                            $getPost->feeling_before  =                $request->feeling_before;
                        }
                        if (isset($request->feeling_after) && !empty($request->feeling_after)) {
                            $getPost->feeling_after   =                $request->feeling_after;
                        }

                        //new update code
                        if(isset($request->feeling_before_info) && !empty($request->feeling_before_info)){
                            $getPost->feeling_before_info =        $request->feeling_before_info;
                        } 
                        if(isset($request->feeling_after_info) && !empty($request->feeling_after_info)){
                            $getPost->feeling_after_info=               $request->feeling_after_info;
                        }
                        //new code update

                        if ($getPost->save()) {

                            //check media and delete from post media.
                            if (isset($request->media_ids) && ($request->media_ids)) {

                                $mediaArr             =                 explode(',', $request->media_ids);

                                Post_media::where('post_id', $postId)->whereNotIn('id', $mediaArr)->delete();

                            }else{

                                Post_media::where('post_id', $postId)->delete();
                            }
                            //check media
                            if (isset($request->media) && !empty($request->media)) {
                                $media              =                $request->file('media');
                                for ($i = 0; $i < count($media); $i++) {
                                    // image
                                    $media_url                  =              uploadPostMedia($media[$i], 1);
                                    if ($media_url['status'] == 200) {
                                        $post_media             =               new Post_media();
                                        //upload media and save in post table
                                        $post_media->post_id    =               $postId;
                                        $post_media->media_type =               1;
                                        $post_media->media_url  =               $media_url['message'];
                                        $post_media->save();
                                    }
                                }
                            }

                            if (isset($request->video) && !empty($request->video)) {
                                $video                          =                $request->file('video');
                                $validator                      =                Validator::make($request->all(), ['thumbnail' => 'required']);
                                $thumbnail                       =               $request->file('thumbnail');
                                for ($i = 0; $i < count($video); $i++) {
                                    // image
                                    $thumbnailType              =                5;
                                    $media_type                 =                2;
                                    $media_url                  =                uploadPostMedia($video[$i], $media_type);
                                    $thumbnail_url              =                uploadPostMedia($thumbnail[$i], $thumbnailType);
                                    // print_r($media_url);die;
                                    if ($media_url['status'] == 200 && $thumbnail_url['status'] == 200) {
                                        $post_media             =               new Post_media();
                                        //upload media and save in post table
                                        $post_media->post_id    =               $postId;
                                        $post_media->media_type =               $media_type;
                                        $post_media->media_url  =               $media_url['message'];
                                        $post_media->media_thumbnail  =         $thumbnail_url['message'];
                                        $post_media->save();
                                    }
                                }
                            }
                            return $this->sendResponsewithoutData("Post  updated successfully!", 200);
                        } else {
                            return $this->sendResponsewithoutData("Not uploaded successfully!", 400);
                        }
                    } else {
                        return $this->sendResponsewithoutData("You are not authorized!", 400);
                    }
                } else {
                    return $this->sendResponsewithoutData("Invalid post!", 400);
                }
            }
        } catch (Exception $e) {
            return $this->sendError(getErrorAsString($e->getMessage()), [], 400);
        }
    }
    #________________________________  E D I T       P O S T    _____________________________________#
}
