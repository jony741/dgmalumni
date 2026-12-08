<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PaymentController;
use App\Support\Qr;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeController extends Controller
{
    public function show(Request $request): View
    {
        $me = $request->user('alumni');

        return view('alumni.me', [
            'me' => $me,
            'qr' => $me->isPaid() ? Qr::svg(route('verify', $me->public_id)) : null,
            'payUrl' => ! $me->isPaid() && config('bkash.enabled') && $me->phone ? PaymentController::payUrl($me) : null,
        ]);
    }
}
