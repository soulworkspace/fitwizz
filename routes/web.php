<?php

declare(strict_types=1);

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ReportDownloadController;
use App\Livewire;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Public
|--------------------------------------------------------------------------
*/
Route::get('/', Livewire\Home::class)->name('home');
Route::get('/locale/{locale}', LocaleController::class)->name('locale');

Route::view('/help', 'pages.help')->name('help');
Route::view('/safety', 'pages.safety')->name('safety');
Route::view('/terms', 'pages.terms')->name('terms');
Route::view('/privacy', 'pages.privacy')->name('privacy');

/*
|--------------------------------------------------------------------------
| 2. Portal switch (one role per account)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:web', 'active'])->get('/dashboard', function () {
    $destination = Auth::user()->portalDashboardRoute();
    abort_if($destination === null, 403, 'This account has no portal access.');

    return redirect()->route($destination);
})->name('dashboard');

/*
|--------------------------------------------------------------------------
| 3. Member portal (athletes / adults / beginners)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:web', 'active', 'role:member,web', 'portal:member'])
    ->prefix('member')
    ->name('member.')
    ->group(function (): void {
        Route::get('/onboarding', Livewire\Onboarding\Wizard::class)->name('onboarding');

        Route::middleware('onboarded')->group(function (): void {
            Route::get('/', Livewire\Dashboard::class)->name('dashboard');
            Route::get('/plan', Livewire\Plan\Show::class)->name('plan');
            Route::get('/workout/{planDay}', Livewire\Workout\Log::class)->name('workout.log');
            Route::get('/progress', Livewire\Progress\Index::class)->name('progress');
            Route::get('/exercises', Livewire\Exercises\Library::class)->name('exercises');
            Route::get('/learn', Livewire\Learn\Hub::class)->name('learn');
            Route::get('/reminders', Livewire\Reminders\Manage::class)->name('reminders');
            Route::get('/reports', Livewire\Reports\Index::class)->name('reports');
            Route::get('/reports/{report}/download', ReportDownloadController::class)->name('reports.download');
            Route::get('/safety', Livewire\Safety\Rescreen::class)->name('safety');
            Route::get('/settings', Livewire\Settings\Profile::class)->name('settings');
            Route::get('/coach', Livewire\MyCoach\Show::class)->name('coach');
        });
    });

/*
|--------------------------------------------------------------------------
| 4. Coach / gym portal (read-only, consent-based)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:web', 'active', 'role:coach,web', 'portal:coach'])
    ->prefix('coach')
    ->name('coach.')
    ->group(function (): void {
        Route::get('/', Livewire\Coach\Dashboard::class)->name('dashboard');
        Route::get('/clients/{client}', Livewire\Coach\ClientShow::class)->name('clients.show');
        Route::get('/profile', Livewire\Coach\Profile::class)->name('profile');
    });

/* Admin lives in the Filament panel at /admin (App\Providers\Filament\AdminPanelProvider). */

require __DIR__ . '/auth.php';
