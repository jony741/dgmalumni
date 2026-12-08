<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Fields an alumnus may change about themselves. Phone (login), class, batch
     * and payment are deliberately absent: only admins change those.
     */
    private const EDITABLE = ['name', 'father_name', 'address', 'profession', 'location', 'whatsapp', 'memory', 'show_phone_to_batch'];

    public function edit(Request $request): View
    {
        return view('alumni.profile', [
            'me' => $request->user('alumni'),
            'locations' => Registration::LOCATIONS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $me = $request->user('alumni');

        $request->merge([
            'whatsapp' => Phone::normalise($request->input('whatsapp')),
            'show_phone_to_batch' => $request->boolean('show_phone_to_batch'),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'profession' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', Rule::in(Registration::LOCATIONS)],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'memory' => ['nullable', 'string', 'max:3000'],
            'show_phone_to_batch' => ['boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'name.required' => 'নাম লিখুন',
            'location.in' => 'একটি বাছাই করুন',
            'photo.image' => 'শুধু ছবি (JPG, PNG, WEBP) আপলোড করুন',
            'photo.mimes' => 'শুধু ছবি (JPG, PNG, WEBP) আপলোড করুন',
            'photo.max' => 'ছবির আকার ৪ MB-এর কম হতে হবে',
            '*.max' => 'লেখা অনেক বড় হয়ে গেছে',
        ]);

        $changes = array_intersect_key($data, array_flip(self::EDITABLE));

        if ($request->hasFile('photo')) {
            $old = $me->photo_path;
            $changes['photo_path'] = $request->file('photo')->store('registrations', 'public');

            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $me->forceFill($changes)->save();

        return redirect()->route('alumni.profile')->with('status', 'আপনার তথ্য হালনাগাদ হয়েছে।');
    }
}
