<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSinglePortalRole
{
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        abort_unless(in_array($request->user()?->portalRole(), explode('|', $roles), true), 403);

        return $next($request);
    }
}
