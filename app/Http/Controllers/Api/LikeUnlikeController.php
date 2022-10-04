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
    //

    public function likeUnliked(Request $request)
    {
        try{
            $validator              =           Validator::make($request->all(),['post_id'=>'required']);

            if ($validator->fails()) {
                return $this->sendError(getErrorAsString($validator->errors()), [], 400);
            }else{
                $myId               =              Auth::id();   
                //check like is there or not with same post id
                $checkLike          =             Post_like::where(['post_id'=>$request->post_id,'user_id'=>$myId])->first();
                if(isset($checkLike) && !empty($checkLike)){
                    
                    $res            =             Post_like::find($checkLike->id)->delete();
                    return $this->sendResponsewithoutData("Post  unlike successfully!", 200);
                    //delete the liked
                }else{
                    $newPost        =           new Post_like();
                    $newPost->post_id =         $request->post_id;
                    $newPost->user_id =         $request->user_id;
                    if($newPost->save()){
                        return $this->sendResponsewithoutData("Post  unlike successfully!", 200);
                    }else{
                        return $this->sendResponsewithoutData("Something went wrong,Please try it again.", 400);
                    }
                    //add like
                }
            }
        }catch(Exception $e){
            return $this->sendError($e->getMessage(), [], 400);
        }
    }

    #________________________________________
}
