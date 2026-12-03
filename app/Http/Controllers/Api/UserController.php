<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\User\GetProfileRequest;
use App\Http\Requests\Api\User\UpdateAccountSettingRequest;
use App\Http\Requests\Api\User\UpdateProfileRequest;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class UserController extends BaseController
{
    private const DEFAULT_USERS_LIMIT = 10;
    private const MAX_USERS_LIMIT     = 50;

    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function userLogout(Request $request)
    {
        try {
            $this->userService->userLogout();

            return $this->sendResponsewithoutData('User logout successfully!', 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'UserController::userLogout failed');
        }
    }

    public function deleteAccount(Request $request)
    {
        try {
            if (Auth::check()) {
                $this->userService->deleteAccount(Auth::id());

                return $this->sendResponsewithoutData('User Deleted Successfully!', 200);
            }

            return $this->sendError('api.something_went_wrong', [], 400);
        } catch (\Exception $e) {
            return $this->handleException($e, 'UserController::deleteAccount failed');
        }
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $user = $this->userService->updateProfile(
                Auth::id(),
                $request->all(),
                $request->file('profile')
            );

            return $this->sendResponse($user, 'Profile Updated!', 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'UserController::updateProfile failed');
        }
    }

    public function getProfile(GetProfileRequest $request)
    {
        try {
            $user = $this->userService->getProfile($request->userid, Auth::id());

            return $this->sendResponse($user, 'User Profile!', 200);
        } catch (\Exception $e) {
            Log::error('UserController::getProfile failed', ['error' => $e->getMessage()]);
            $code = $e->getCode() == 404 ? 404 : 500;

            return $this->sendError($e->getMessage(), [], $code);
        }
    }

    public function getAllUsers(Request $request)
    {
        try {
            $limit = min(
                max((int) $request->input('limit', self::DEFAULT_USERS_LIMIT), 1),
                self::MAX_USERS_LIMIT
            );

            $users = $this->userService->getAllUsers(
                $limit,
                $request->input('search'),
                Auth::id()
            );

            return $this->sendResponse($users, 'User Profile!', 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'UserController::getAllUsers failed');
        }
    }

    public function updateAccountSetting(UpdateAccountSettingRequest $request)
    {
        try {
            $message = $this->userService->updateAccountSetting($request->is_turn_off_feed, Auth::id());

            return $this->sendResponsewithoutData($message, 200);
        } catch (\Exception $e) {
            Log::error('UserController::updateAccountSetting failed', ['error' => $e->getMessage()]);

            return $this->sendError('Not updated!', [], 400);
        }
    }

    public function updateMealNotification(Request $request)
    {
        try {
            $userDetail = $this->userService->updateMealNotification(Auth::id(), $request->all());

            return $this->sendResponse($userDetail, 'updated successfully.', 200);
        } catch (\Exception $e) {
            return $this->handleException($e, 'UserController::updateMealNotification failed');
        }
    }
}
