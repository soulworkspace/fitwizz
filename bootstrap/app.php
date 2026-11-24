<?php

declare(strict_types=1);

use App\Exceptions\EntitlementException;
use App\Exceptions\SafetyGateException;
use App\Http\Middleware\EnsureFeature;
use App\Http\Middleware\EnsureOnboarded;
use App\Http\Middleware\EnsureSinglePortalRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetLocale::class]);
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'portal' => EnsureSinglePortalRole::class,
            'role' => RoleMiddleware::class,
            'onboarded' => EnsureOnboarded::class,
            'feature' => EnsureFeature::class,
        ]);
        // Payment providers post here server-to-server (signature-verified in the controller).
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Domain exceptions escaping a normal (non-Livewire) request become a friendly flash.
        $exceptions->render(function (SafetyGateException|EntitlementException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __($e->translationKey())], 422);
            }

            return redirect()->route('member.dashboard')->with('error', __($e->translationKey()));
        });
    })->create();
