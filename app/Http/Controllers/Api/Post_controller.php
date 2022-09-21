<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Post;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Api\BaseController;

class Post_controller extends BaseController
{
    //

    public function sendPost(Request $request)
    {
        $validator                      =       Validator::make($request->all(), ['title' => 'required', 'description' => 'required', 'feeling_before' => 'required', 'feeling_after' => 'required', 'media' => 'required','media_type'=>'required']);

        if ($validator->fails()) {
            return $this->sendError(getErrorAsString($validator->errors()), [], 400);
        } else {
            # code...
            $send_post                  =                new Post();
            $send_post->title           =                $request->title;
            $send_post->description     =                $request->description;
            $send_post->feeling_before  =                $request->feeling_before;
            $send_post->feeling_after   =                $request->feeling_after;
            if ($send_post->save()) {
                //check media
                if (isset($request->media) && !empty($request->media)) {
                    $media              =                $request->file('media');
                    $media_type         =               explode(',',$request->media_type);

                    for ($i=0; $i <count($media) ; $i++) { 
                        if($media_type[$i]==1){             // image
                            uploadPostMedia($request,$media_type[$i]);
                        }elseif ($media_type[$i]==2) {      //video
                            # code...
                            
                        }

                        //upload media and save in post table
                        
                        # code...
                    }
                }
            } else {
                # code...
            }
        }

        # code...
    }
}
