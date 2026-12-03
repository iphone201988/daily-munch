<?php

namespace App\Services;

use App\Models\DefaultMealTime;
use App\Models\Follow;
use App\Models\HungerCuesTimes;
use App\Models\MealTimes;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UserService
{
    public function userLogout()
    {
        if (Auth::check()) {
            Auth::user()->token()->revoke();
            return true;
        }
        throw new \Exception("User not authenticated", 401);
    }

    public function deleteAccount($authId)
    {
        $hasDeleted = User::find($authId)->delete();
        if ($hasDeleted) {
            Auth::user()->token()->revoke();
            return true;
        }
        throw new \Exception("User not Deleted!", 400);
    }

    public function updateProfile($authId, array $data, $imageFile = null)
    {
        $newImagePath = null;
        $oldImagePath = null;

        DB::beginTransaction();
        try {
            $user = User::find($authId);
            if (!$user) {
                throw new \Exception("User not found.", 404);
            }

            if (isset($data['name']) && !empty($data['name'])) {
                $user->name = strip_tags($data['name']);
            }

            if (isset($data['username']) && !empty($data['username'])) {
                $isUsernameExist = User::where('username', '=', $data['username'])
                    ->where('id', '!=', $authId)
                    ->exists();
                if ($isUsernameExist) {
                    throw new \Exception("Username Already Exist!", 400);
                }
                $user->username = strip_tags($data['username']);
            }

            if (isset($data['biography']) && !empty($data['biography'])) {
                $user->biography = strip_tags($data['biography']);
            }

            if ($imageFile) {
                $oldImagePath  = $user->profile;
                $newImagePath  = Storage::disk('public')->putFile('users/profile', $imageFile);
                if (!$newImagePath) {
                    throw new \RuntimeException('Failed to store uploaded file.');
                }
                $user->profile = $newImagePath;
            }

            foreach ([
                'post_comment_permission',
                'post_like_permission',
                'account_type',
                'is_see_public_post',
                'is_hide_friend_activity',
                'undiscoverable',
            ] as $field) {
                if (isset($data[$field])) {
                    $user->{$field} = $data[$field];
                }
            }

            $user->Is_profile_completed = 1;
            $user->save();

            DB::commit();

            // Delete old profile image only after DB commit succeeds
            if ($newImagePath && $oldImagePath && $oldImagePath !== $newImagePath) {
                Storage::disk('public')->delete($oldImagePath);
            }

            return $user;
        } catch (\Throwable $e) {
            DB::rollBack();

            // Clean up newly uploaded file if the transaction failed
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            Log::error('Profile update failed', [
                'user_id' => $authId,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    public function getProfile($userId, $authId)
    {
        if ($userId != $authId) {
            $user = User::where(['id' => $userId, 'is_active' => 1, 'undiscoverable' => 1])->first();
        } else {
            $user = User::where(['id' => $userId, 'is_active' => 1])->first();
        }

        if (!$user) {
            throw new \Exception("User not found.", 404);
        }

        $is_follow = Follow::where(['user_id' => $authId, 'followed_user_id' => $userId])->first();
        $user->is_follow = $is_follow ? $is_follow->follow_status : 0;

        return $user;
    }

    public function getAllUsers($limit, $search, $authId)
    {
        $users = User::select("*")
            ->where('is_active', 1)
            ->where('id', '!=', $authId)
            ->whereNotNull('name')
            ->when($search, function ($query) use ($search) {
                return $query->where('username', 'LIKE', '%' . $search . '%');
            }, function ($query) {
                return $query->where('account_type', '=', 1);
            })
            ->where('undiscoverable', 1)
            ->paginate($limit);

        // N+1 Optimization: Fetch all follows for this page in 1 query
        $userIds = $users->pluck('id');
        $follows = Follow::where('user_id', $authId)
            ->whereIn('followed_user_id', $userIds)
            ->get()
            ->keyBy('followed_user_id');

        $users->getCollection()->transform(function ($user) use ($follows) {
            $follow = $follows->get($user->id);
            $user->is_follow = $follow ? $follow->follow_status : 0;
            return $user;
        });

        return $users;
    }

    public function updateAccountSetting($isTurnOffFeed, $authId)
    {
        $userSetting = User::find($authId);
        
        if (!$userSetting) {
            throw new \Exception("User not found.", 404);
        }

        if ($isTurnOffFeed == 2) {
            $userSetting->is_see_public_post = 2;
            $userSetting->account_type = 2;
            $userSetting->is_hide_friend_activity = 2;
            
            if ($userSetting->save()) {
                return "Turn off feed successfully!";
            }
        } elseif ($isTurnOffFeed == 1) {
            $userSetting->undiscoverable = 2;
            
            if ($userSetting->save()) {
                return "Undiscoverable status update successfully!";
            }
        }

        throw new \Exception("Not updated!", 400);
    }

    public function updateMealNotification($authId, array $data)
    {
        DB::beginTransaction();

        try {
            $user = User::find($authId);
            if (!$user) {
                throw new \Exception("User not found.", 404);
            }

            if (isset($data['mealNotification'])) {
                MealTimes::where('user_id', $authId)->delete();

                if ((int) $data['mealNotification'] === 1) {
                    $timings = !empty($data['mealTiming'])
                        ? explode(',', $data['mealTiming'])
                        : DefaultMealTime::where('is_active', 1)->pluck('time')->all();

                    foreach ($timings as $time) {
                        $userMealTime          = new MealTimes();
                        $userMealTime->time    = $time;
                        $userMealTime->user_id = $authId;
                        $userMealTime->save();
                    }

                    $user->meal_notification = 1;
                } else {
                    $user->meal_notification = 0;
                }

                $user->save();
            }

            if (isset($data['hunger_cues_notification'])) {
                if ((int) $data['hunger_cues_notification'] === 1) {
                    $cuesTime       = HungerCuesTimes::firstOrNew(['user_id' => $authId]);
                    $cuesTime->time = !empty($data['hunger_cues_time']) ? $data['hunger_cues_time'] : '120';
                    $cuesTime->save();

                    $user->hunger_cues_notification = 1;
                } else {
                    HungerCuesTimes::where('user_id', $authId)->delete();
                    $user->hunger_cues_notification = 0;
                }

                $user->save();
            }

            DB::commit();

            $userDetail                     = User::with('mealTime')->where('id', $authId)->first();
            $hungerCuesTime                 = HungerCuesTimes::where(['user_id' => $authId, 'is_active' => 1])->first();
            $userDetail['hunger_cues_time'] = $hungerCuesTime ? $hungerCuesTime['time'] : null;

            return $userDetail;
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('UserService::updateMealNotification failed', [
                'user_id' => $authId,
                'error'   => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
