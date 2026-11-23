<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $strict = ! $this->app->isProduction();

        // N+1 detection in dev: logged, never fatal for the user.
        Model::preventLazyLoading($strict);
        Model::handleLazyLoadingViolationUsing(static function (Model $model, string $relation): void {
            logger()->warning('N+1 lazy load: ' . $model::class . "::{$relation}");
        });
        Model::preventSilentlyDiscardingAttributes($strict);

        Password::defaults(static fn () => Password::min(8)->letters()->numbers());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Vite::prefetch(concurrency: 3);
    }
}
