<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Services\RegistrationCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('alumni.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $me = $request->user('alumni');

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'current_password.required' => 'বর্তমান পাসওয়ার্ড লিখুন',
            'password.required' => 'নতুন পাসওয়ার্ড লিখুন',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে',
            'password.confirmed' => 'দুটি নতুন পাসওয়ার্ড মেলেনি',
        ]);

        if (! Hash::check($request->input('current_password'), $me->password)) {
            return back()->withErrors(['current_password' => 'বর্তমান পাসওয়ার্ড সঠিক নয়']);
        }

        RegistrationCredentials::setByOwner($me, $request->input('password'));
        $request->session()->regenerate();

        return redirect()->route('alumni.me')->with('status', 'পাসওয়ার্ড পরিবর্তন হয়েছে।');
    }
}
