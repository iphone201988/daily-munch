<?php 


use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
// use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Carbon\Carbon;

    if (! function_exists('getErrorAsString')) {
        function getErrorAsString($messagearr)
        {
        $message = '';
        if (is_string($messagearr)) {
        return $messagearr;
        }
        $totalmsg = $messagearr->count();
        foreach ($messagearr->all() as $key => $value) {
        $message .= $key < $totalmsg - 1 ? $value . '/' : $value;
        }
        return $message;
        }
    }


    function random_code(){
    
        return rand(111111, 999999);
    }
    
    
    function allUpper($str){
        return strtoupper($str);
    }

  function image_upload($image,$path){
    //$destinationPath    =       "./images/";
    $year_folder        =       $path . date("Y");
    $month_folder       =       $year_folder . '/' . date("m");
    !file_exists($year_folder) && mkdir($year_folder, 0777);
    !file_exists($month_folder) && mkdir($month_folder, 0777);
    $destinationPath    =       $month_folder;
    $profileImage       =       date('YmdHis') . "." . $image->getClientOriginalExtension();
    $image->move($destinationPath, $profileImage);
    return $destinationPath."/".$profileImage;
}


function uploads($file,$path)
{
    
    if($file) {
        $fileName   = time() . $file->getClientOriginalName();
        Storage::disk('public')->put($path . $fileName, File::get($file));
        $file_name  = $file->getClientOriginalName();
        $file_type  = $file->getClientOriginalExtension();
        return       $path . $fileName;
    }
   
}


function pictureUpload($file,$path){
    $fileName   = time() . $file->getClientOriginalName();
    Storage::disk('public')->put($path . $fileName, File::get($file));
    $file_name  = $file->getClientOriginalName();
    $file_type  = $file->getClientOriginalExtension();
    $filePath   = 'storage/'.$path . $fileName;
}

function generateReferenceCode($length = 20) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

## Get random password
function randomCode($length = 9, $add_dashes = false, $available_sets = 'param'){
	$sets = array();
    if(strpos($available_sets, 'p') !== false)
        $sets[] = 'abcdefghjkmnpqrstuvwxyz';
    if(strpos($available_sets, 'a') !== false)
        $sets[] = 'ABCDEFGHJKMNPQRSTUVWXYZ';
    if(strpos($available_sets, 'r') !== false)
        $sets[] = '23456789';
   
    // if(strpos($available_sets, 's') !== false)
    //     $sets[] = '@#$&*?';

    $all = '';
    $password = '';
    foreach($sets as $set)
    {
        $password .= $set[array_rand(str_split($set))];
        $all .= $set;
    }

    $all = str_split($all);
    for($i = 0; $i < $length - count($sets); $i++)
        $password .= $all[array_rand($all)];

    $password = str_shuffle($password);

    if(!$add_dashes)
        return $password;

    $dash_len = floor(sqrt($length));
    $dash_str = '';
    while(strlen($password) > $dash_len)
    {
        $dash_str .= substr($password, 0, $dash_len) . '-';
        $password = substr($password, $dash_len);
    }
    $dash_str .= $password;
    return $dash_str;
}




if (! function_exists('upload_file')) {
    function upload_file($file, $folder)
    {
        return Storage::disk('public')->put($folder, $file);
    }
}

// if (! function_exists('qr_code_generator')) {
//     function qr_code_generator($qr_code)
//     {
//         $image              =       \QrCode::format('png')->generate('BossApp-'.$qr_code);
//         $output_file        =       '/qr_codes/qr_code-' . time() .'.png';
//         $url                =       Storage::disk('public')->put($output_file, $image); //storage/app/public/img/qr-code/img-1557309130.png
//         return $output_file;
//     }
// }
    if (! function_exists('getErrorAsString')) {
    function getUtcToLocalTimeStamp($date,$timezone)
        {
            $date = Carbon::createFromFormat('Y-m-d H:i:s', $date,'UTC');
            $date->setTimezone($timezone);
            return $date->toDateTimeString();
        }
    }

    if (! function_exists('time_elapsed_string')) {
        function time_elapsed_string($datetime, $full = false) {
            // echo $datetime;die;
            $now = new DateTime;
            $ago = new DateTime($datetime);
        //  $ago=DateTime::createFromFormat('Y-m-d H:m:i', $datetime, new DateTimeZone('Asia/Kolkata'));
        //  print_r($ago);die;
        //  $ago=$datetime->setTimezone(new DateTimeZone('Asia/Kolkata'));
            // $ago=$datetime->timezone('Asia/Kolkata')->toDateTimeString();
            $diff = $now->diff($ago);
            $diff->w = floor($diff->d / 7);
            $diff->d -= $diff->w * 7;
        
            $string = array(
                'y' => 'year',
                'm' => 'month',
                'w' => 'week',
                'd' => 'day',
                'h' => 'hour',
                'i' => 'minute',
                's' => 'second',
            );
            foreach ($string as $k => &$v) {
                if ($diff->$k) {
                    $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
                } else {
                    unset($string[$k]);
                }
            }
        
            if (!$full) $string = array_slice($string, 0, 1);
            return $string ? implode(', ', $string) . ' ago' : 'just now';
        }
    }
