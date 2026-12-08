<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\Bkash\BkashException;
use App\Services\PaymentService;
use App\Services\RegistrationCredentials;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * Signed link to a registration's payment page (valid for 7 days).
     */
    public static function payUrl(Registration $registration): string
    {
        return URL::temporarySignedRoute('payment.show', now()->addDays(7), ['registration' => $registration]);
    }

    public static function resultUrl(Payment $payment): string
    {
        return URL::temporarySignedRoute('payment.result', now()->addDays(30), ['payment' => $payment]);
    }

    public function show(Registration $registration): View|RedirectResponse
    {
        abort_unless(config('bkash.enabled'), 404);

        if ($registration->isPaid() && $payment = $registration->completedPayment()) {
            return redirect()->to(self::resultUrl($payment));
        }

        return view('payment.pay', [
            'registration' => $registration,
            'fee' => $this->payments->fee(),
            'startUrl' => URL::temporarySignedRoute('payment.start', now()->addHours(2), ['registration' => $registration]),
        ]);
    }

    public function start(Registration $registration): RedirectResponse
    {
        abort_unless(config('bkash.enabled'), 404);

        if ($registration->isPaid()) {
            return redirect()->to(self::payUrl($registration));
        }

        try {
            return redirect()->away($this->payments->start($registration));
        } catch (BkashException $e) {
            Log::error('bKash create payment failed', ['registration' => $registration->public_id, 'code' => $e->bkashCode, 'message' => $e->getMessage()]);

            return redirect()->to(self::payUrl($registration))
                ->with('payment_error', 'এই মুহূর্তে bKash-এর সাথে সংযোগ করা যাচ্ছে না। কিছুক্ষণ পর আবার চেষ্টা করুন।');
        }
    }

    /**
     * bKash sends the customer back here: ?paymentId=…&status=success|failure|cancel
     * The status is only a hint; the outcome is decided by our server-side checks.
     */
    public function callback(Request $request): RedirectResponse
    {
        $paymentId = $request->query('paymentId', $request->query('paymentID'));
        $status = $request->query('status');

        abort_unless(
            is_string($paymentId) && preg_match('/^[A-Za-z0-9]{1,64}$/', $paymentId)
            && in_array($status, ['success', 'failure', 'cancel'], true),
            404,
        );

        $payment = Payment::where('bkash_payment_id', $paymentId)->firstOrFail();
        $payment = $this->payments->handleCallback($payment, $status);

        return redirect()->to(self::resultUrl($payment));
    }

    public function result(Payment $payment): View
    {
        $registration = $payment->registration;

        // If this attempt failed but another one succeeded, show the success.
        if (! $payment->isCompleted() && $registration->isPaid()) {
            $payment = $registration->completedPayment() ?? $payment;
        }

        // Login details are shown on the success page only for a day after payment.
        $password = $payment->isCompleted() && $payment->paid_at?->gt(now()->subDay())
            ? RegistrationCredentials::reveal($registration)
            : null;

        return view('payment.result', [
            'payment' => $payment,
            'registration' => $registration,
            'password' => $password,
            'pending' => $payment->status === PaymentStatus::Initiated,
            'retryUrl' => $registration->isPaid() ? null : self::payUrl($registration),
        ]);
    }

    public function lookupForm(): View
    {
        abort_unless(config('bkash.enabled'), 404);

        return view('payment.lookup', ['fee' => $this->payments->fee()]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        abort_unless(config('bkash.enabled'), 404);

        $request->merge(['phone' => Phone::normalise($request->input('phone'))]);
        $request->validate(
            ['phone' => ['required', 'regex:/^01[3-9]\d{8}$/']],
            ['phone.required' => 'সঠিক মোবাইল নম্বর দিন', 'phone.regex' => 'সঠিক মোবাইল নম্বর দিন'],
        );

        $registration = Registration::where('phone', $request->input('phone'))->first();

        if (! $registration) {
            return back()->withInput()->withErrors(['phone' => 'এই নম্বরে কোনো নিবন্ধন পাওয়া যায়নি। আগে নিবন্ধন করুন।']);
        }

        if ($registration->isPaid()) {
            return back()->withInput()->with('lookup_paid', true);
        }

        return redirect()->to(self::payUrl($registration));
    }
}
