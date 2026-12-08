<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Illuminate\View\View;

class VerifyController extends Controller
{
    /**
     * Public check-in page opened by scanning a registration card's QR code.
     */
    public function show(Registration $registration): View
    {
        return view('verify', ['registration' => $registration]);
    }
}
