<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Registration;
use App\Support\Photo;
use Illuminate\Http\RedirectResponse;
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

        $registration = Registration::create($data);

        if (config('bkash.enabled')) {
            return redirect()->to(PaymentController::payUrl($registration));
        }

        return redirect()->route('register')->with('registered', true);
    }
}
