<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Post;
use App\Models\Post_media;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Api\BaseController;
use Exception;
use Illuminate\Support\Facades\Auth;

class Post_controller extends BaseController
{
    //

    public function sendPost(Request $request)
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


    #____________________________ G E T      U S E R S     P O S T   ___________________________________#
    public function getUserPost(Request $request)
    {
        
        $validator                          =               Validator::make($request->all(),['userid'=>'required']);
        if ($validator->fails()) {
            return $this->sendError(getErrorAsString($validator->errors()), [], 400);
        }else {


            $data       =      Post::select('posts.*','f1.name as feeling_before_name','f2.name as feeling_after_name')->join('feelings as f1','posts.feeling_before','=','f1.id')->join('feelings as f2','posts.feeling_after','=','f2.id')->where('posts.user_id','=',$request->userid)->with(['getPostMedia'])->paginate(10); 
        //    // $data       =      Post::select('posts.*','f1.name as feeling_before_name')->join('feelings as f1','posts.feeling_before','=','f1.id')->join('feelings as f2','posts.feeling_after','=','f2.id')->where('posts.user_id','=',$request->userid)->with(['getPostMedia'])->get(); 

        //     $data = tap(Post::with(['getPostMedia','before_post','after_post'])->where('user_id',$request->userid)->paginate(10))->map(function ($data) {
        //     //    $data->data = $data; 
        //         return [
        //             'id'  => $data->id,
        //             'user_id'  => $data->user_id,
        //             'title'  => $data->title,
        //             'description'  => $data->description,
        //             'feeling_before'=>$data->feeling_before,
        //             'feeling_after'=>$data->feeling_after,
        //             'privacy_type'  => $data->privacy_type,
        //             'is_active'  => $data->is_active,
        //             'created_at'  => $data->created_at,
        //             'updated_at'  => $data->updated_at,
        //           //  'before_post'            => $data->before_post->name,
        //             //'after_post'         => $data->after_post->name,
        //             'media'             => $data->getPostMedia,
                    
        //         ];
        //     });

            // $data = Post::join('state', 'state.country_id', '=', 'country.country_id')
            //   		->join('city', 'city.state_id', '=', 'state.state_id')
            //   		->get(['country.country_name', 'state.state_name', 'city.city_name']);
            return $this->sendResponse( $data, "Registered successfully.", 200);

        }
    }
    #___________________________________________ E N D  ________________________________________________#

}
