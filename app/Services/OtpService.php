<?php

namespace App\Services;

use App\Jobs\SendEmailJob;
use App\Models\User;
use App\Models\UserOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OtpService
{
    public const LENGTH = 6;
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Invalidate any open OTP for this purpose, create a new one and email it.
     * The email is dispatched after any surrounding DB transaction commits.
     * Returns false if the email could not be dispatched (e.g. SMTP failure on a
     * sync queue); the user can then request a resend.
     */
    public function send(User $user, string $purpose = UserOtp::PURPOSE_REGISTRATION): bool
    {
        $code = (string) random_int(10 ** (self::LENGTH - 1), (10 ** self::LENGTH) - 1);

        UserOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->delete();

        UserOtp::create([
            'user_id'    => $user->id,
            'purpose'    => $purpose,
            'code_hash'  => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        $message = 'Your Eldizer verification code is <strong>' . $code . '</strong>.<br>'
            . 'It expires in ' . self::TTL_MINUTES . ' minutes. Do not share this code with anyone.';

        try {
            SendEmailJob::dispatch($message, $user->email, $user->name, 'Verify your account')
                ->afterCommit();
        } catch (\Throwable $e) {
            Log::error('OTP email failed for user ' . $user->id . ': ' . $e->getMessage());
            return false;
        }

        return true;
    }

    /**
     * Seconds the user must still wait before another OTP can be sent (0 = can send now).
     */
    public function cooldownRemaining(User $user, string $purpose = UserOtp::PURPOSE_REGISTRATION): int
    {
        $last = UserOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if (!$last) {
            return 0;
        }

        $elapsed = (int) $last->created_at->diffInSeconds(now(), true);

        return max(0, self::RESEND_COOLDOWN_SECONDS - $elapsed);
    }

    /**
     * Check a code; consumes the OTP on success and counts failed attempts.
     */
    public function verify(User $user, string $code, string $purpose = UserOtp::PURPOSE_REGISTRATION): bool
    {
        $otp = UserOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (!$otp || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (!Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            return false;
        }

        $otp->consumed_at = now();
        $otp->save();

        return true;
    }
}
