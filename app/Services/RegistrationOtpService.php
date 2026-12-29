<?php

namespace App\Services;

use App\Models\RegistrationOtp;
use App\Models\WhstappSubscriber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Registration phone verification — OTP is sent from the panel's own
 * admin-connected WhatsApp number (not a per-subscriber key, since the
 * person registering doesn't have one yet). Nothing is written to
 * `users` until the code is verified, so an abandoned attempt never
 * squats a name/email/phone (same reasoning as Hisab's register flow).
 */
class RegistrationOtpService
{
    public const MAX_SEND_PER_WINDOW = 3;

    public const SEND_WINDOW_MINUTES = 10;

    public const MAX_VERIFY_ATTEMPTS = 5;

    public const EXPIRES_IN_MINUTES = 10;

    public function throttleKeyForSend(string $phone, string $ip): string
    {
        return 'register-otp-send:'.$phone.'|'.$ip;
    }

    public function canSend(string $phone, string $ip): bool
    {
        return ! RateLimiter::tooManyAttempts($this->throttleKeyForSend($phone, $ip), self::MAX_SEND_PER_WINDOW);
    }

    public function availableInSeconds(string $phone, string $ip): int
    {
        return RateLimiter::availableIn($this->throttleKeyForSend($phone, $ip));
    }

    public function createAndSend(string $name, string $email, string $phone, string $password, string $ip): RegistrationOtp
    {
        RateLimiter::hit($this->throttleKeyForSend($phone, $ip), self::SEND_WINDOW_MINUTES * 60);

        // A resend for the same phone replaces any earlier draft outright.
        RegistrationOtp::where('phone', $phone)->delete();

        $code = (string) random_int(100000, 999999);

        $otp = RegistrationOtp::create([
            'phone' => $phone,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'code' => $code,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
        ]);

        $this->sendWhatsApp($phone, $code);

        return $otp;
    }

    /**
     * @return array{ok: bool, message: ?string}
     */
    public function verify(RegistrationOtp $otp, string $code): array
    {
        if ($otp->isConsumed()) {
            return ['ok' => false, 'message' => 'Ei OTP already use hoye geche.'];
        }

        if ($otp->isExpired()) {
            return ['ok' => false, 'message' => 'OTP-er meyad shesh — notun OTP chaite হবে।'];
        }

        if ($otp->attempts >= self::MAX_VERIFY_ATTEMPTS) {
            return ['ok' => false, 'message' => 'Onek baar vul try hoyeche — notun OTP chaite হবে।'];
        }

        if (! hash_equals($otp->code, $code)) {
            $otp->increment('attempts');

            return ['ok' => false, 'message' => 'OTP code mile nai.'];
        }

        $otp->update(['consumed_at' => now()]);

        return ['ok' => true, 'message' => null];
    }

    private function sendWhatsApp(string $phone, string $code): void
    {
        $sender = WhstappSubscriber::whereHas('user.roles', fn ($q) => $q->where('roles.id', 1))
            ->where('status', 'connected')
            ->whereNotNull('session')
            ->first();

        $baseUrl = config('services.sma.base_url');
        $engineApiKey = config('services.sma.api_key');

        if (! $sender || ! $baseUrl || ! $engineApiKey) {
            Log::warning("[RegisterOTP] Admin WhatsApp not connected or SMA config missing, OTP not delivered. to={$phone} code={$code}");

            return;
        }

        $text = "Apnar registration verify korar OTP: {$code}\n"
            .'Meyad: '.self::EXPIRES_IN_MINUTES." minute.\n"
            .'Ei code kauke share korben na.';

        try {
            $response = Http::withHeaders(['X-API-Key' => $engineApiKey])
                ->timeout(15)
                ->post(rtrim($baseUrl, '/').'/api/messages/send', [
                    'sessionId' => $sender->session,
                    'numbers' => [$phone],
                    'text' => $text,
                ]);

            if (! $response->successful()) {
                Log::error("[RegisterOTP] engine send failed status={$response->status()} body={$response->body()}");
            }
        } catch (\Throwable $e) {
            Log::error('[RegisterOTP] exception: '.$e->getMessage());
        }
    }
}
