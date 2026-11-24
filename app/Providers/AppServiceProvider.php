<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $strict = ! $this->app->isProduction();

        Model::preventLazyLoading($strict);
        Model::handleLazyLoadingViolationUsing(static function (Model $model, string $relation): void {
            logger()->warning('N+1 lazy load: ' . $model::class . "::{$relation}");
        });
        Model::preventSilentlyDiscardingAttributes($strict);

        Password::defaults(static fn () => Password::min(8)->letters()->numbers());

        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));

            // Force https only when the site is really served over https (APP_URL=https://…).
            // Otherwise `php artisan serve` (http://127.0.0.1:8000) gets https links it cannot answer.
            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }

            Livewire::setUpdateRoute(static function ($handle) {
                return Route::post('/livewire/update', $handle)
                    ->middleware('web');
            });

            Livewire::setScriptRoute(static function ($handle) {
                return Route::get('/livewire/livewire.js', $handle);
            });
        }

        Vite::prefetch(concurrency: 3);
    }
}