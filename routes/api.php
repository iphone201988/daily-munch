<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\VerifyEmailOtp;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\Feelings_Controller;
use App\Http\Controllers\Api\FollowUnfollowController;
use App\Http\Controllers\Api\Post_controller;
use App\Http\Controllers\Api\LikeUnlikeController;
use App\Http\Controllers\Api\PostCommentController;
use App\Http\Controllers\Api\FriendPostController;
use PHPUnit\TextUI\XmlConfiguration\Group;
use App\Http\Controllers\Api\NotificationController;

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
Route::middleware('throttle:10,1')->controller(RegisterController::class)->group(function () {
    Route::post('/signup', 'register_user');
    Route::post('/signin', 'login_user');
    Route::post('/social_login', 'social_login');
});




Route::middleware(['auth:api', 'throttle:10,1'])->controller(VerifyEmailOtp::class)->group(function () {
    Route::post('/verify_otp', 'verify_otp');
});

Route::post('/forgot_password', [VerifyEmailOtp::class, 'forgot_password'])->middleware('throttle:10,1');




Route::middleware('auth:api')->controller(UserController::class)->group(function () {
    Route::post('/userLogout', 'userLogout');
});

Route::middleware(['auth:api', 'verified.email'])->controller(UserController::class)->group(function () {
    Route::post('/deleteAccount', 'deleteAccount');
    Route::post('/updateProfile', 'updateProfile');
    Route::get('/getProfile','getProfile');
    Route::get('/getAllUsers','getAllUsers');
    Route::put('/updateAccountSetting','updateAccountSetting');
    Route::post('/updateMealNotification', 'updateMealNotification');
});



Route::middleware(['auth:api', 'verified.email'])->controller(Feelings_Controller::class)->group(function(){
    Route::get('/getFeelings','getFeelings');
});

Route::middleware(['auth:api', 'verified.email'])->controller(Post_controller::class)->group(function(){
    Route::post('/sendPost','sendPost');
    Route::get('/getUserPost','getUserPost');
    Route::get('/posts','posts');
    Route::get('/getPostDetail','getPostDetail');
    Route::post('/testDate','testDate');
    Route::delete('/deletePost','deletePost');
    Route::get('/myFoodBlogs','myFoodBlogs');
    Route::post('/editPost','editPost');
});

Route::middleware(['auth:api', 'verified.email'])->controller(FollowUnfollowController::class)->group(function(){
Route::post('/followUnfollow','followUnfollow');
Route::put('/acceptDeclineFollowRequest','acceptDeclineFollowRequest');
});

Route::middleware(['auth:api', 'verified.email'])->controller(LikeUnlikeController::class)->group(function(){
Route::post('/likeUnliked','likeUnliked');
Route::get('/likes','likes');
});
// Route::controller(VerifyEmailOtp::class)->group(function () {
//     Route::post('/verify_otp', 'verify_otp');
//     Route::post('/forgot_password', 'forgot_password');
// })->middleware('auth');
Route::middleware(['auth:api', 'verified.email'])->controller(PostCommentController::class)->group(function(){
Route::post('/commentOnPost','commentOnPost');
Route::get('/comments','comments');
});

Route::middleware(['auth:api', 'verified.email'])->controller(FriendPostController::class)->group(function(){
Route::get('/friendsPost','friendsPost');
});

Route::middleware(['auth:api', 'verified.email'])->controller(NotificationController::class)->group(function(){
    Route::get('/notifications','notifications');
});