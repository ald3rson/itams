<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\PeripheralController;
use App\Http\Controllers\PublicQrCodeController;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

// Public Routes
Route::get('peripherals/{token}/qr-code', [PublicQrCodeController::class, 'show'])
    ->name('public.peripheral.qr-code');

// Authenticated Routes
Route::middleware(['auth'])->group(function () {
    Route::get('peripherals/{peripheral}/edit', [PeripheralController::class, 'edit'])
        ->name('peripherals.edit');
});


Route::get('login/azure', function () {
    return Socialite::driver('azure')->redirect();
})->name('login.azure');

Route::get('login/azure/redirect', function () {
    $azureUser = Socialite::driver('azure')->user();
    
    // Find or create the user
    $user = User::updateOrCreate(
        ['email' => $azureUser->email],
        [
            'name' => $azureUser->name,
            'email' => $azureUser->email,
            // Add any other fields you want to update/create
        ]
    );

    // Log the user in
    Auth::login($user);

    // Redirect to the dashboard or home page
    return redirect()->intended(config('filament.home_url', '/'));
})->name('login.azure.callback');