<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Support\Phone;
use App\Support\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Fields an alumnus may change about themselves. Phone (login), class, batch
     * and payment are deliberately absent: only admins change those.
     */
    private const EDITABLE = [
        'name', 'father_name', 'mother_name', 'gender', 'blood_group', 'address',
        'profession', 'organization_name', 'organization_address', 'location', 'whatsapp', 'show_phone_to_batch',
    ];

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
            'mother_name' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(array_keys(Registration::GENDERS))],
            'blood_group' => ['nullable', Rule::in(Registration::BLOOD_GROUPS)],
            'address' => ['nullable', 'string', 'max:255'],
            'profession' => ['nullable', 'string', 'max:255'],
            'organization_name' => ['nullable', 'string', 'max:255'],
            'organization_address' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', Rule::in(Registration::LOCATIONS)],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'show_phone_to_batch' => ['boolean'],
            'photo' => Photo::rules(),
        ], [
            'name.required' => 'নাম লিখুন',
            'location.in' => 'একটি বাছাই করুন',
            'gender.in' => 'একটি বাছাই করুন',
            'blood_group.in' => 'একটি বাছাই করুন',
            ...Photo::messages(),
            '*.max' => 'লেখা অনেক বড় হয়ে গেছে',
        ]);

        $changes = array_intersect_key($data, array_flip(self::EDITABLE));

        if ($request->hasFile('photo')) {
            // The old file is kept so the activity log can show the before / after photos.
            $changes['photo_path'] = Photo::store($request->file('photo'));
        }

        $me->forceFill($changes)->save();

        return redirect()->route('alumni.profile')->with('status', 'আপনার তথ্য হালনাগাদ হয়েছে।');
    }
}
