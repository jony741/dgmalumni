<?php

use App\Http\Controllers\Alumni\BatchController;
use App\Http\Controllers\Alumni\LoginController;
use App\Http\Controllers\Alumni\MeController;
use App\Http\Controllers\Alumni\PasswordController;
use App\Http\Controllers\Alumni\ProfileController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\VerifyController;
use App\Http\Middleware\EnsureRegistrationPaid;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Golden Jubilee profile photo frame: runs entirely in the visitor's browser, photos are never uploaded
Route::view('/golden-jubilee/photo-frame', 'photo-frame')->name('photo-frame');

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

// Registered alumni: login, own card and profile, own batch (read-only)
Route::middleware('guest:alumni')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('alumni.login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1')->name('alumni.login.submit');
});

Route::middleware('auth:alumni')->prefix('me')->name('alumni.')->group(function () {
    Route::get('/', [MeController::class, 'show'])->name('me');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/batch', [BatchController::class, 'index'])->middleware(EnsureRegistrationPaid::class)->name('batch');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

// QR code on the registration card opens this (event check-in)
Route::get('/verify/{registration:public_id}', [VerifyController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('verify');

// Keep old static links working.
Route::redirect('/index.html', '/', 301);
Route::redirect('/register.html', '/register', 301);

// Admin panel language (বাংলা / English): saved on the admin's account, and in the session for the login page.
Route::post('/admin-language/{locale}', function (string $locale) {
    abort_unless(array_key_exists($locale, SetAdminLocale::LOCALES), 404);

    session([SetAdminLocale::SESSION_KEY => $locale]);
    auth('web')->user()?->forceFill(['locale' => $locale])->save();

    return back();
})->middleware('throttle:30,1')->name('admin.locale');
