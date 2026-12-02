<?php

declare(strict_types=1);

/**
 * Purpose: Restricts protected operational routes strictly to `Vital` tier members.
 * Domain Context: `Part` (Tier 2) members are redirected to `/events` and receive `403`
 *                 if attempting to access `/dashboard`, `/feedback-data`, `/attendance`,
 *                 or Vital-only PIN/triage endpoints.
 * Key Dependencies: `App\Enums\UserTier`.
 */

namespace App\Http\Middleware;

use App\Enums\UserTier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVitalTier
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->tier === UserTier::Vital,
            403,
            'Halaman ini hanya dapat diakses oleh pengurus inti (Vital).'
        );

        return $next($request);
    }
}
