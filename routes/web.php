<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'landing');

// Dashboard + settings are provided by SecretDrop Livewire routes
// (routes/secretdrop.php), which are loaded after this file via bootstrap/app.php.
// The named `dashboard` route lives there so Breeze's post-login redirect works.

Route::view('/profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
