<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('/register', [RegistrationController::class, 'create'])->name('register');
Route::post('/register', [RegistrationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('register.store');

// Registration fee via bKash
Route::get('/register/pay', [PaymentController::class, 'lookupForm'])->name('payment.lookup');
Route::post('/register/pay', [PaymentController::class, 'lookup'])
    ->middleware('throttle:5,1')
    ->name('payment.lookup.submit');

Route::get('/register/{registration:public_id}/pay', [PaymentController::class, 'show'])
    ->middleware('signed')
    ->name('payment.show');
Route::post('/register/{registration:public_id}/pay', [PaymentController::class, 'start'])
    ->middleware(['signed', 'throttle:5,1'])
    ->name('payment.start');

Route::get('/payment/bkash/callback', [PaymentController::class, 'callback'])
    ->middleware('throttle:30,1')
    ->name('payment.callback');
Route::get('/payment/{payment:public_id}', [PaymentController::class, 'result'])
    ->middleware('signed')
    ->name('payment.result');

// Keep old static links working.
Route::redirect('/index.html', '/', 301);
Route::redirect('/register.html', '/register', 301);
