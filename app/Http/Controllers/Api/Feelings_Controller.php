<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Feeling;
use App\Http\Controllers\Api\BaseController;
use Exception;

class Feelings_Controller extends BaseController
{
    //GET ALL FEELINGS
    public function getFeelings(Request $request)
    {
        try{
            $feelings                =              Feeling::where(['is_active' => 1, 'user_id' => 0])->orderBy('name')->get();
            return $this->sendResponse($feelings, "Food feelings!.", 200);

        }catch(Exception $e){
            \Illuminate\Support\Facades\Log::error('Feelings_Controller::getFeelings failed', ['error' => $e->getMessage()]);
            return $this->sendError($e->getMessage(), [], 400);

        }
    }
    // GET ALL FEELINGS

    




}
