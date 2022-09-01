<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RegisterController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });
Route::controller(RegisterController::class)->group(function () {
    Route::post('/signup', 'register_user');
    Route::post('/signin', 'login_user');
    Route::post('/social_login', 'social_login');
    Route::post('/forgot_password', 'forgot_password');
    Route::post('/generateQr', 'generateQr');
    Route::post('/qr_login', 'qr_login');


});
