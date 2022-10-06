<?php


use Illuminate\Support\Facades\Storage;
use PhpParser\Node\Stmt\Catch_;

use Illuminate\Support\Facades\File;

function uploadPostMedia($image,$media_type)
{

   // print_r($request);die;
    try {

        // $image                  =           $request->file('media');
        //$imageName              =           time().'.'.$image->extension();  
        // $image_name             =           time().$image->getClientOriginalName();
        // $extension = $image->getClientOriginalExtension();
        if ($media_type == 1) {
            $folder             =           "posts/images";
        } elseif ($media_type == 3) {                     //audio
            $folder             =           "posts/audios";
        } elseif ($media_type == 2) {              // video
            $folder             =           "posts/videos";
            # code...
        } elseif ($media_type == 4) {              // location
            $folder             =           "posts/documents";
        }elseif ($media_type == 5) {              // location
            $folder             =           "posts/thumbnail";
        }else {                                  // meta data 
            $folder             =           "posts/raw";
        }
        // $image =  time() .'_'. $request->media;  
        // dd($image);die; 

        // $fileName = time().$image->getClientOriginalName();
        // $image->storeAs($folder, $fileName);

        $storageLink        =    Storage::disk('public')->put($folder, $image);
        return array('status' => 200, 'message' => $storageLink);
        //      Storage::disk('public')->put($folder, $imageName);
        //  return       $folder . $imageName;

    } catch (Exception $e) {
        return array('status' => 400, 'message' => $e->getMessage());
    }
}
