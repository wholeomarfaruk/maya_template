<?php

use App\Http\Controllers\Website\GreetingCardController;
use Illuminate\Support\Facades\Route;

// Public website: translated content + RTL/LTR direction based on the visitor's
// chosen language (cookie-driven, see App\Http\Middleware\SetFrontendLocale),
// plus a staff-bypass for maintenance mode. This must run inside the `web`
// group (after StartSession) so auth()->check() actually reflects the
// visitor's session — the global middleware stack runs before sessions start.
// Second sign-in step for email / SMS one-time codes (after a correct
// password — see App\Actions\Fortify\RedirectIfTwoFactorAuthenticatable).
Route::middleware('guest')
    ->get('/two-factor-otp', \App\Livewire\Auth\OtpChallenge::class)
    ->name('two-factor.otp');

// Screen size / timezone from <x-device-fingerprint-script> (once a day per browser).
Route::post('/device-signal', [\App\Http\Controllers\DeviceSignalController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('device-signal');

Route::middleware([
    \App\Http\Middleware\SetFrontendLocale::class,
    \App\Http\Middleware\PreventPublicMaintenanceForStaff::class,
])->group(function () {
    // Home page = greeting card generator (Admin → Greeting Card).
    Route::get('/', [GreetingCardController::class, 'index'])->name('home');
});

// Greeting card helpers. Card files exist only for social app browsers and expire after 1 hour.
Route::prefix('greeting-card')->name('greeting.card.')->controller(GreetingCardController::class)->group(function () {
    Route::post('/downloaded', 'track')->middleware('throttle:greeting-card-download')->name('downloaded');
    Route::post('/file', 'store')->middleware('throttle:greeting-card-file')->name('file.store');
    Route::get('/image/{token}', 'image')->middleware('throttle:60,1')->name('image');
    Route::get('/download/{token}', 'download')->middleware('throttle:60,1')->name('download');
    Route::get('/saved/{token}', 'saved')->middleware('throttle:60,1')->name('saved');
});
