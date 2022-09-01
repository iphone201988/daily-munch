<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use mail;
use App\Mail\NotifyMail;
use Carbon\Carbon;

class BaseController extends Controller
{
    //
     //
     public function sendResponse($result, $message,$code)
     {
         $response = [
             'status' => $code,
             'message' => $message,
             'data'    => $result,
 
         ];
 
         return response()->json($response, $code);
     }
 
 
     public function sendResponsewithoutData($message,$code)
     {
         $response = [
             'status' => $code,
             'message' => $message,
         ];
 
         return response()->json($response, $code);
     }
 
 
     /**
      * return error response.
      *
      * @return \Illuminate\Http\Response
      */
     public function sendError($error, $errorMessages = [], $code = 404)
     {
         $response = [
             'status' => $code,
             'message' => $error,
         ];
 
         if(!empty($errorMessages)){
             $response['data'] = $errorMessages;
         }
 
         return response()->json($response, $code);
     }
 
     function errorStringMessage($messagearr){
 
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
     }
 
     function validationErrorsToString($errArray) {
         $valArr = array();
         foreach ($errArray->toArray() as $key => $value) {
           //  $errStr = $key.' '.$value[0];
             $errStr = $value[0];
             array_push($valArr, $errStr);
         }
         if(!empty($valArr)){
             $errStrFinal = implode(',', $valArr);
         }
         return $errStrFinal;
     }
}
