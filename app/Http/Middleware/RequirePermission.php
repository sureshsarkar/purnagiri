<?php

namespace App\Http\Middleware;

use App\Services\AccessService;
use Closure;
use Illuminate\Http\Request;

/** Route middleware: perm:bookings.view,passengers.view  => user needs ANY of the listed permissions. */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        abort_unless(app(AccessService::class)->canAny($request->user(), $permissions), 403);

        return $next($request);
    }
}
