<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Registration;
use App\Support\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('register', [
            'classes' => Registration::CLASSES,
            'locations' => Registration::LOCATIONS,
            'paymentsEnabled' => (bool) config('bkash.enabled'),
            'fee' => (float) config('bkash.fee'),
        ]);
    }

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            $data['photo_path'] = Photo::store($request->file('photo'));
        }

        // Came back after abandoning (not paying)? Reuse that entry, even if an admin deleted it,
        // so the person keeps their reg. no. and goes straight on to payment.
        $registration = Registration::withTrashed()->abandoned()->where('phone', $data['phone'])->first();

        if ($registration) {
            $oldPhoto = isset($data['photo_path']) ? $registration->photo_path : null;

            if ($registration->trashed()) {
                $registration->restore();
            }

            $registration->forceFill(['registered_at' => now()])->fill($data)->save();

            if ($oldPhoto !== null) {
                Storage::disk('public')->delete($oldPhoto);
            }
        } else {
            $registration = Registration::create($data);
        }

        if (config('bkash.enabled')) {
            return redirect()->to(PaymentController::payUrl($registration));
        }

        return redirect()->route('register')->with('registered', true);
    }
}
