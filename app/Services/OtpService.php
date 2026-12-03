<?php

namespace App\Services;

use App\Mail\NotifyMail;
use App\Mail\ResetPassword;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    private const OTP_EXPIRY_MINUTES = 10;

    public function handleEmailVerification(int $userId, int $type, ?string $otp = null): array
    {
        $user = User::find($userId);

        if ($type === 1) {
            return $this->verifyEmailOtp($user, $otp);
        }

        return $this->resendEmailOtp($user);
    }

    public function handleForgotPassword(string $email, int $type, ?string $otp = null, ?string $password = null): array
    {
        $user = User::where('email', $email)->first();

        if (!$user) {
            return ['status' => 400, 'message' => 'Email doesnt Exists!'];
        }

        if ($type === 1) {
            return $this->sendPasswordResetOtp($user);
        }

        if ($type === 2) {
            return $this->verifyPasswordResetOtp($user, $otp);
        }

        return $this->resetPassword($user, $password);
    }

    private function verifyEmailOtp(?User $user, ?string $otp): array
    {
        if (!$user || empty($user->email_verification_code)) {
            return ['status' => 400, 'message' => 'Invalid otp!.'];
        }

        $isNotExpired = strtotime((string) $user->email_otp_expiry_time) > strtotime(Carbon::now());

        if (!$isNotExpired) {
            $this->clearEmailOtp($user);
            return ['status' => 400, 'message' => 'Invalid otp!'];
        }

        if ($user->email_verification_code != $otp) {
            return ['status' => 400, 'message' => 'Invalid otp!'];
        }

        $user->has_email_verified      = 1;
        $user->email_verification_code = null;
        $user->email_otp_expiry_time   = null;

        if ($user->save()) {
            return ['status' => 200, 'message' => 'Email Verified!'];
        }

        return ['status' => 400, 'message' => 'Otp expire, please try it again!'];
    }

    private function resendEmailOtp(?User $user): array
    {
        if (!$user) {
            return ['status' => 400, 'message' => 'User not found.'];
        }

        [$otp, $expiry] = $this->generateOtpAndExpiry();

        $user->email_verification_code = $otp;
        $user->email_otp_expiry_time   = $expiry;
        $user->save();

        Mail::to($user->email)->send(new NotifyMail([
            'otp'  => $otp,
            'name' => 'Dear app user',
        ]));

        if (Mail::failures()) {
            return ['status' => 400, 'message' => 'Failed to send otp on email, Please try it again!'];
        }

        return ['status' => 200, 'message' => 'Verification otp send on you email, Please check!'];
    }

    private function sendPasswordResetOtp(User $user): array
    {
        [$otp, $expiry] = $this->generateOtpAndExpiry();

        $user->password_reset_code      = $otp;
        $user->password_otp_expiry_time = $expiry;
        $user->password_link_status     = 1;
        $user->save();

        try {
            Mail::to($user->email)->send(new ResetPassword([
                'otp'  => $otp,
                'name' => $user->name,
            ]));
        } catch (\Exception $e) {
            Log::error('OtpService::sendPasswordResetOtp mail failed', ['error' => $e->getMessage()]);
            return ['status' => 400, 'message' => $e->getMessage()];
        }

        return ['status' => 200, 'message' => 'Password reset otp sent on registerd email!'];
    }

    private function verifyPasswordResetOtp(User $user, ?string $otp): array
    {
        if (empty($user->password_reset_code)) {
            return ['status' => 400, 'message' => 'Invalid otp.'];
        }

        $isNotExpired = strtotime((string) $user->password_otp_expiry_time) > strtotime(Carbon::now());

        if (!$isNotExpired || $user->password_reset_code != $otp) {
            $this->clearPasswordOtp($user);
            return ['status' => 400, 'message' => 'Invalid otp!'];
        }

        $this->clearPasswordOtp($user);

        return ['status' => 200, 'message' => 'Password Otp Verified!'];
    }

    private function resetPassword(User $user, string $password): array
    {
        $user->password                 = Hash::make($password);
        $user->password_link_status     = 1;
        $user->password_reset_code      = null;
        $user->password_otp_expiry_time = null;

        if ($user->save()) {
            return ['status' => 200, 'message' => 'Password changes successfully!'];
        }

        return ['status' => 400, 'message' => 'Password changes successfully, please resend otp!'];
    }

    private function generateOtpAndExpiry(): array
    {
        return [
            random_code(),
            Carbon::now()->addMinutes(self::OTP_EXPIRY_MINUTES),
        ];
    }

    private function clearEmailOtp(User $user): void
    {
        $user->email_verification_code = null;
        $user->email_otp_expiry_time   = null;
        $user->save();
    }

    private function clearPasswordOtp(User $user): void
    {
        $user->password_link_status     = null;
        $user->password_reset_code      = null;
        $user->password_otp_expiry_time = null;
        $user->save();
    }
}
