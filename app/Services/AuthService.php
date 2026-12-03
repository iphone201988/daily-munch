<?php

namespace App\Services;

use App\Models\User;
use App\Mail\NotifyMail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class AuthService
{
    /**
     * Handles user registration securely using DB transactions.
     */
    public function registerUser(array $data)
    {
        DB::beginTransaction();

        try {
            $user = new User;
            $user->email = $data['email'];
            $user->password = Hash::make($data['password']);
            $user->device_type = $data['device_type'];
            $user->device_token = $data['device_token'];
            
            if (!$user->save()) {
                throw new \Exception("Something went wrong, Please try it again.", 400);
            }

            $this->sendVerificationEmail($user);

            DB::commit();

            return $this->generateAuthResponse($user);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('AuthService error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            throw $e;
        }
    }

    /**
     * Handles standard email/password login.
     */
    public function loginUser(array $credentials, array $deviceData)
    {
        if (!auth()->attempt($credentials)) {
            throw new \Exception("Email or  password is incorrect!", 400); // Matches legacy string
        }

        $authUser = auth()->user();
        if ($authUser->is_active == 0 || $authUser->is_active == 2) {
            throw new \Exception("User not active or deleted!", 400);
        }

        DB::beginTransaction();
        try {
            $user = User::find($authUser->id);
            $user->device_type = $deviceData['device_type'];
            $user->device_token = $deviceData['device_token'];
            $user->login_type = 1;
            $user->save();

            if ($user->has_email_verified == 0) {
                $this->sendVerificationEmail($user);
            }

            DB::commit();

            return $this->generateAuthResponse($user);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('AuthService error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            throw $e;
        }
    }

    /**
     * Handles complex social login flows (lookup, update, or create).
     */
    public function socialLogin(array $data)
    {
        DB::beginTransaction();
        try {
            $user = User::where('social_id', $data['social_id'])->first();

            if ($user) {
                $user = $this->updateExistingSocialUser($user, $data);
            } elseif (isset($data['email'])) {
                $checkEmail = User::where('email', $data['email'])->first();
                if ($checkEmail) {
                    $user = $this->linkSocialToEmailUser($checkEmail, $data);
                } else {
                    $user = $this->createNewSocialUser($data);
                }
            } else {
                $user = $this->createNewSocialUser($data);
            }

            DB::commit();

            return $this->generateAuthResponse($user);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('AuthService error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            throw $e;
        }
    }

    /**
     * ------------------------------------------------------------------
     * PRIVATE MODULAR SUBFUNCTIONS (DRY & Readable)
     * ------------------------------------------------------------------
     */

    private function sendVerificationEmail(User $user)
    {
        $emailVerifyOtp = random_code();
        $otp_expiry_time = Carbon::now()->addMinutes(10);
        
        $user->email_verification_code = $emailVerifyOtp;
        $user->email_otp_expiry_time = $otp_expiry_time;
        $user->save();
        
        $emailVerify = ['otp' => $emailVerifyOtp, 'name' => 'Dear app user'];
        Mail::to($user->email)->send(new NotifyMail($emailVerify));

        if (count(Mail::failures()) > 0) {
            throw new \Exception('Sorry! Please try again latter', 400); // Matches legacy typo
        }
    }

    private function generateAuthResponse(User $user)
    {
        // Reload to ensure we return a fresh instance
        $userDetail = User::find($user->id);
        $userDetail->token = $user->createToken(env('PASSPORT_SECURITY_TOKEN'))->accessToken;
        return $userDetail;
    }

    private function updateExistingSocialUser(User $user, array $data)
    {
        if ($user->is_active != 1) {
            throw new \Exception("Your account is not active or deleted!", 400);
        }

        if (isset($data['email'])) {
            $user->email = $data['email'];
        }

        return $this->syncSocialDeviceAndName($user, $data);
    }

    private function linkSocialToEmailUser(User $user, array $data)
    {
        if ($user->is_active != 1) {
            throw new \Exception("User not active or deleted!", 400);
        }

        $user->social_id = $data['social_id'];

        return $this->syncSocialDeviceAndName($user, $data);
    }

    private function syncSocialDeviceAndName(User $user, array $data)
    {
        $user->device_type = $data['device_type'];
        $user->device_token = $data['device_token'];
        $user->login_type = $data['login_type'];

        if (empty($user->name) && !empty($data['name'])) {
            $user->name = strip_tags($data['name']);
        }

        $user->save();
        return $user;
    }

    private function createNewSocialUser(array $data)
    {
        $user = new User;
        $user->social_id = $data['social_id'];
        $user->device_type = $data['device_type'];
        $user->device_token = $data['device_token'];
        $user->login_type = $data['login_type'];
        $user->account_created_type = 2;
        $user->has_email_verified = 1;
        
        if (isset($data['name'])) {
            $user->name = strip_tags($data['name']);
        }

        if (!$user->save()) {
            throw new \Exception("Something went wrong!", 400);
        }

        return $user;
    }
}
