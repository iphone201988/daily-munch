<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Notification;

use mail;
use App\Mail\NotifyMail;
use Carbon\Carbon;

class BaseController extends Controller
{
    //
    //
    public function sendResponse($result, $message, $code)
    {
        $response = [
            'status' => $code,
            'message' => $message,
            'data'    => $result,

        ];

        return response()->json($response, $code);
    }


    public function sendResponsewithoutData($message, $code)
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

        if (!empty($errorMessages)) {
            $response['data'] = $errorMessages;
        }

        return response()->json($response, $code);
    }

    protected function handleException(\Throwable $e, string $context = '')
    {
        if ($context !== '') {
            Log::error($context, ['error' => $e->getMessage()]);
        }

        $code = $e->getCode() == 400 ? 400 : 500;
        $msg  = $code == 400 ? $e->getMessage() : 'An unexpected error occurred. Please try again.';

        return $this->sendError($msg, [], $code);
    }

    function errorStringMessage($messagearr)
    {

        if (!function_exists('getErrorAsString')) {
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

    function validationErrorsToString($errArray)
    {
        $valArr = array();
        foreach ($errArray->toArray() as $key => $value) {
            //  $errStr = $key.' '.$value[0];
            $errStr = $value[0];
            array_push($valArr, $errStr);
        }
        if (!empty($valArr)) {
            $errStrFinal = implode(',', $valArr);
        }
        return $errStrFinal;
    }

    #____________________________ SEND NOTIFICATION ____________________________________#
    public function sendNotification($notificationsId, $follwedUid, $pushMessage, $notification_type)
    {
        if (!function_exists('IosPush')) {
            require_once app_path('Notification_helper.php');
        }

        $getNotification        =    Notification::where('id', $notificationsId)->first();
        $followedUser           =     User::select('device_type', 'name', 'profile', 'device_token')->where('id', $follwedUid)->first();
        if (isset($followedUser) && !empty($followedUser)) {
            if ($followedUser->device_type == 1 && $followedUser->device_token != null) {      //IOS USERS
                IosPush($followedUser->device_token, $pushMessage, $notification_type, $getNotification);
            } else {                                  //ANDROID USER
                androidPushNotification($followedUser->device_token, $pushMessage, $notification_type, $getNotification);
            }
        }
        # code...
    }
    #__________________________________ E N D  _________________________________________#
}
