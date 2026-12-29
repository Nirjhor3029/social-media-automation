<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RegistrationOtp;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\RegistrationOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | Two-step flow: collect name/email/phone/password, send a WhatsApp OTP
    | to the phone (from the panel's own connected admin number), then only
    | create the user once that code is verified. Nothing lands in `users`
    | before verification, so an abandoned attempt can't squat a phone/email.
    |
    */

    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct()
    {
        $this->middleware('guest');
    }

    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function sendOtp(Request $request, RegistrationOtpService $otpService)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'phone.regex' => 'Shothik BD mobile number din (jemon 01812299657).',
        ]);

        if (! $otpService->canSend($data['phone'], $request->ip())) {
            $seconds = $otpService->availableInSeconds($data['phone'], $request->ip());

            throw ValidationException::withMessages([
                'phone' => "Onek baar try hoyeche — {$seconds} second por abar try korun.",
            ]);
        }

        $otpService->createAndSend($data['name'], $data['email'], $data['phone'], $data['password'], $request->ip());

        return redirect()->route('register.verify.form', ['phone' => $data['phone']]);
    }

    public function showVerifyForm(Request $request)
    {
        $phone = $request->query('phone', '');

        if (! $phone || ! RegistrationOtp::where('phone', $phone)->whereNull('consumed_at')->exists()) {
            return redirect()->route('register')->with('message', 'Age registration form ta abar purno korun.');
        }

        return view('auth.register-verify', ['phone' => $phone]);
    }

    public function verifyOtp(Request $request, RegistrationOtpService $otpService)
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'string'],
        ]);

        $otp = RegistrationOtp::where('phone', $data['phone'])->latest('id')->first();

        if (! $otp) {
            throw ValidationException::withMessages(['code' => 'Ei phone-er jonno kono OTP pawa jayni — notun kore try korun.']);
        }

        $result = $otpService->verify($otp, $data['code']);

        if (! $result['ok']) {
            throw ValidationException::withMessages(['code' => $result['message']]);
        }

        $user = User::create([
            'name' => $otp->name,
            'email' => $otp->email,
            'phone' => $otp->phone,
            'phone_verified_at' => now(),
            'password' => $otp->password,
            // Leaving this null makes it an empty text field next to a
            // password field on the admin Edit User form, which Chrome's
            // autofill fills in with a saved login's username unprompted.
            'user_name' => $otp->email,
        ]);

        $otp->delete();

        Auth::login($user);

        return redirect($this->redirectTo);
    }
}
