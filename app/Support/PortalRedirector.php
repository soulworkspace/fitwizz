<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

class PortalRedirector
{
    /** Same-host "intended" URL inside the member portal, else the member dashboard. */
    public function memberDestination(Request $request): string
    {
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return route('member.dashboard');
        }

        $parts = parse_url($intended);
        $path = $parts['path'] ?? '';

        if (
            ! is_string($path)
            || ! ($path === '/member' || str_starts_with($path, '/member/'))
            || (isset($parts['host']) && strcasecmp($parts['host'], $request->getHost()) !== 0)
        ) {
            return route('member.dashboard');
        }

        return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }

    public function loginRouteFor(User $user): ?string
    {
        return match ($user->portalRole()) {
            User::ROLE_ADMIN => 'filament.admin.auth.login',
            User::ROLE_COACH => 'coach.login',
            User::ROLE_MEMBER => 'login',
            default => null,
        };
    }
}
