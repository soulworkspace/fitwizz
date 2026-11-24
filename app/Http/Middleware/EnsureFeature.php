<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Feature;
use App\Services\Billing\Entitlements;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Route gate for paid features: `->middleware('feature:coach_chat')`. Sends locked users to the Upgrade page. */
final class EnsureFeature
{
    public function __construct(private readonly Entitlements $entitlements) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();
        $flag = Feature::from($feature);

        if ($user !== null && ! $this->entitlements->allows($user, $flag)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('billing.feature_locked.' . $feature)], 402);
            }

            return redirect()->route('member.upgrade', ['feature' => $feature]);
        }

        return $next($request);
    }
}
