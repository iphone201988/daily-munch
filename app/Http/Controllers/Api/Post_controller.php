<?php

namespace App\Http\Controllers\Api;

use \App\Http\Requests\Api\StorePostRequest;
use App\Http\Controllers\Api\BaseController;
use App\Http\Controllers\Controller;
use App\Models\Feeling;
use App\Models\Follow;
use App\Models\Post;
use App\Models\Post_comments;
use App\Models\Post_like;
use App\Models\Post_media;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class Post_controller extends BaseController
{
    protected $postService;

    public function __construct(\App\Services\PostService $postService)
    {
        $this->postService = $postService;
    }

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

    public function sendPost(StorePostRequest $request)
    {
        try {
            $this->postService->createPost(
                $request->all(),
                $request->file('media'),
                $request->file('video'),
                $request->file('thumbnail') ?? [],
                Auth::id()
            );
            return $this->sendResponsewithoutData("Post  uploaded successfully!", 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'Post_controller error');
        }
    }

    #____________________________ G E T      U S E R S     P O S T   ___________________________________#
    public function getUserPost(\App\Http\Requests\Api\GetUserPostRequest $request)
    {
        try {
            $posts = $this->postService->getUserPosts($request->userid, $request->input('limit', 10), Auth::id());
            
            // Format data exactly like the legacy API using the resource, maintaining the pagination wrapper
            $posts->setCollection(\App\Http\Resources\Api\PostResource::collection($posts)->collection);
            
            return $this->sendResponse($posts, "User posts!", 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Post_controller error', ['error' => $e->getMessage()]);
            \Log::error('Error in getUserPost: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $code = $e->getCode() == 404 ? 404 : 500;
            $msg = $code == 404 ? $e->getMessage() : 'An unexpected error occurred. Please try again.';
            return $this->sendError($msg, [], $code);
        }
    }
    #___________________________________________ E N D  ________________________________________________#

    #______________________________________ G E T   P O S T     G L O B A L L Y ______________________________#
    public function posts(\App\Http\Requests\Api\GetGlobalPostsRequest $request)
    {
        try {
            $posts = $this->postService->getGlobalPosts(
                $request->input('limit', 10), 
                Auth::user(), 
                Auth::id()
            );
            
            // Format data exactly like the legacy API using the resource
            $posts->setCollection(\App\Http\Resources\Api\PostResource::collection($posts)->collection);
            
            return $this->sendResponse($posts, "Posts!.", 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Post_controller error', ['error' => $e->getMessage()]);
            \Log::error('Error in posts: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return $this->sendError('An unexpected error occurred. Please try again.', [], 500);
        }
    }
    #______________________________________ G E T   P O S T     G L O B A L L Y ______________________________#


    #___________________________  G E T    P A R T I C U L A R     P O S T    D E T A I L  ____________________________#
    public function getPostDetail(\App\Http\Requests\Api\PostIdRequest $request)
    {
        try {
            $post = $this->postService->getPostDetail($request->post_id, Auth::id());
            return $this->sendResponse(new \App\Http\Resources\Api\PostResource($post), "Post detail!", 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Post_controller error', ['error' => $e->getMessage()]);
            \Log::error('Error in getPostDetail: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $code = $e->getCode() == 404 ? 404 : 500;
            $msg = $code == 404 ? $e->getMessage() : 'An unexpected error occurred. Please try again.';
            return $this->sendError($msg, [], $code);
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
    public function deletePost(\App\Http\Requests\Api\PostIdRequest $request)
    {
        try {
            $this->postService->deletePost($request->post_id, Auth::id());
            return $this->sendResponsewithoutData("Post  deleted successfully!", 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Post_controller error', ['error' => $e->getMessage()]);
            \Log::error('Error in deletePost: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $code = in_array($e->getCode(), [403, 404]) ? 400 : 500; // Original returned 400
            $msg = $code != 500 ? $e->getMessage() : 'An unexpected error occurred. Please try again.';
            return $this->sendError($msg, [], $code);
        }
    }
    #_______________________________ D E L E T E       P O S T  __________________________________#


    #__________________________________ G E T    M Y   A L L      P O S T ________________________________________#
    public function myFoodBlogs(Request $request)
    {
        try {
            $postDates = $this->postService->getMyFoodBlogs(Auth::id());
            return $this->sendResponse($postDates, "Post detail!", 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Post_controller error', ['error' => $e->getMessage()]);
            \Log::error('Error in myFoodBlogs: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return $this->sendError('An unexpected error occurred. Please try again.', [], 500);
        }
    }
    #__________________________________ G E T    M Y   A L L      P O S T ________________________________________#



    #________________________________  E D I T       P O S T    _____________________________________#
    public function editPost(\App\Http\Requests\Api\EditPostRequest $request)
    {
        try {
            $this->postService->updatePost(
                $request->post_id,
                $request->all(),
                $request->media_ids,
                $request->file('media'),
                $request->file('video'),
                $request->file('thumbnail') ?? [],
                Auth::id()
            );
            return $this->sendResponsewithoutData("Post  updated successfully!", 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Post_controller error', ['error' => $e->getMessage()]);
            \Log::error('Error in editPost: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            // Maintain original API contract for failures (using 400 broadly)
            $code = in_array($e->getCode(), [400, 403, 404]) ? 400 : 500;
            $msg = $code !== 500 ? $e->getMessage() : 'An unexpected error occurred. Please try again.';
            return $this->sendError($msg, [], $code);
        }
    }
    #________________________________  E D I T       P O S T    _____________________________________#
}
