<?php

declare(strict_types=1);

use App\Http\Controllers\LogoutController;
use App\Livewire\Auth\CoachLogin;
use App\Livewire\Auth\CoachRegister;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');

    Route::get('/coach/login', CoachLogin::class)->name('coach.login');
    Route::get('/coach/register', CoachRegister::class)->name('coach.register');
});

Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');
