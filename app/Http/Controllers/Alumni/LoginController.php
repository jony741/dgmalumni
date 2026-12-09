<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(): View
    {
        return view('alumni.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['phone' => Phone::normalise($request->input('phone'))]);
        $credentials = $request->validate(
            [
                'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
                'password' => ['required', 'string', 'max:100'],
            ],
            [
                'phone.required' => 'সঠিক মোবাইল নম্বর দিন',
                'phone.regex' => 'সঠিক মোবাইল নম্বর দিন',
                'password.required' => 'পাসওয়ার্ড লিখুন',
            ],
        );

        $key = 'alumni-login:'.Str::lower($credentials['phone']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput($request->only('phone'))
                ->withErrors(['phone' => "অনেকবার ভুল চেষ্টা হয়েছে। {$minutes} মিনিট পর আবার চেষ্টা করুন।"]);
        }

        if (! Auth::guard('alumni')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()->withInput($request->only('phone'))
                ->withErrors(['phone' => 'মোবাইল নম্বর বা পাসওয়ার্ড সঠিক নয়।']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $registration = Auth::guard('alumni')->user();
        $registration->forceFill(['last_login_at' => now()])->saveQuietly();
        ActivityLog::record($registration, 'login', 'Student logged in');

        return redirect()->intended(route('alumni.me'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('alumni')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('alumni.login')->with('status', 'আপনি লগআউট করেছেন।');
    }
}
