<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\PortalRedirector;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function __construct(private readonly PortalRedirector $redirector) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->is_active) {
            $loginRoute = ($user ? $this->redirector->loginRouteFor($user) : null) ?? 'login';

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($loginRoute)->withErrors(['login' => __('app.auth.inactive')]);
        }

        return $next($request);
    }
}
