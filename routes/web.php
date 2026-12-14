<?php

use App\Http\Controllers\Account\ActivityController;
use App\Http\Controllers\Account\ContactController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Account\SessionController;
use App\Http\Controllers\Admin\AccessController;
use App\Http\Controllers\Admin\ApplicationLogController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\WhatsAppLogController;
use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BranchSwitchController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// SECTION: AUTHENTICATION (guests) — password, then WhatsApp OTP
Route::middleware(['guest', 'prevent-back-history'])->group(function () {
    Route::controller(LoginController::class)->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');
        Route::post('/login', 'login')->middleware('throttle:login')->name('login.attempt');

        Route::get('/login/verify', 'showOtpForm')->name('login.otp');
        Route::post('/login/verify', 'verifyOtp')->middleware('throttle:otp')->name('login.otp.verify');
        Route::post('/login/resend', 'resendOtp')->middleware('throttle:otp')->name('login.otp.resend');
        Route::post('/login/cancel', 'cancel')->name('login.cancel');
    });

    // SECTION: FORGOT PASSWORD — WhatsApp OTP, then new password
    Route::controller(ForgotPasswordController::class)->prefix('forgot-password')->group(function () {
        Route::get('/', 'showRequestForm')->name('password.request');
        Route::post('/', 'sendCode')->middleware('throttle:forgot-password')->name('password.send');

        Route::get('/verify', 'showVerifyForm')->name('password.verify');
        Route::post('/verify', 'verifyCode')->middleware('throttle:otp')->name('password.verify.submit');
        Route::post('/resend', 'resendCode')->middleware('throttle:otp')->name('password.resend');

        Route::get('/reset', 'showResetForm')->name('password.reset');
        Route::post('/reset', 'reset')->middleware('throttle:account-security')->name('password.update');
        Route::post('/cancel', 'cancel')->name('password.cancel');
    });
});

// SECTION: ACCOUNT ACTIVATION — link sent on WhatsApp from the Access module
Route::middleware(['prevent-back-history'])->controller(ActivationController::class)->group(function () {
    Route::get('/activate/{token}', 'show')->middleware('throttle:activation')->name('activation.show');
    Route::post('/activate/{token}', 'store')->middleware('throttle:activation')->name('activation.store');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// SECTION: TEMPORARY PASSWORD MUST BE REPLACED
Route::get('/account/set-password', [PasswordController::class, 'showForced'])
    ->middleware(['auth', 'prevent-back-history'])->name('password.force');

// SECTION: SIGNED-IN AREA
Route::middleware(['auth', 'password.current', 'prevent-back-history'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // NOTE: MY ACCOUNT
    Route::post('/branch/switch', BranchSwitchController::class)->middleware('throttle:account-security')->name('branch.switch');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('branches', BranchController::class)->except('show');
        Route::resource('roles', RoleController::class)->except('show');
        Route::resource('permissions', PermissionController::class)->only(['index', 'store', 'destroy']);
        Route::get('access/username', [AccessController::class, 'username'])->middleware('throttle:60,1')->name('access.username');
        Route::post('access/{user}/resend', [AccessController::class, 'resend'])->middleware('throttle:account-security')->name('access.resend');
        Route::patch('access/{user}/suspend', [AccessController::class, 'suspend'])->name('access.suspend');
        Route::patch('access/{user}/restore', [AccessController::class, 'restore'])->name('access.restore');
        Route::resource('access', AccessController::class)->except('show')->parameters(['access' => 'user']);
        Route::get('logs/whatsapp', [WhatsAppLogController::class, 'index'])->name('logs.whatsapp');
        Route::get('logs/application', [ApplicationLogController::class, 'index'])->name('logs.application');
    });

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:account-security')->name('profile.update');

        Route::get('/security', [SecurityController::class, 'show'])->name('security');
        Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:account-security')->name('password.update');

        Route::post('/contact/{type}', [ContactController::class, 'request'])->whereIn('type', ContactController::TYPES)->middleware('throttle:account-security')->name('contact.request');
        Route::post('/contact-verify', [ContactController::class, 'verify'])->middleware('throttle:otp')->name('contact.verify');
        Route::post('/contact-resend', [ContactController::class, 'resend'])->middleware('throttle:otp')->name('contact.resend');
        Route::post('/contact-cancel', [ContactController::class, 'cancel'])->name('contact.cancel');

        Route::get('/sessions', [SessionController::class, 'index'])->name('sessions');
        Route::delete('/sessions/others', [SessionController::class, 'destroyOthers'])->middleware('throttle:account-security')->name('sessions.others');
        Route::delete('/sessions/{key}', [SessionController::class, 'destroy'])->where('key', '[a-f0-9]{16}')->middleware('throttle:account-security')->name('sessions.destroy');

        Route::delete('/trusted-devices', [SessionController::class, 'forgetDevices'])->middleware('throttle:account-security')->name('trusted.forget');
        Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
    });
});
