<?php

namespace App\Http\Middleware;

use App\Services\AccessService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the whole admin area. Runs on EVERY request, so deactivating an account, changing a role
 * or a permission takes effect on the very next request (no re-login needed).
 */
class EnsureStaffAccess
{
    public const DENIED = 'Access Denied – You do not have permission to perform this action. Please contact the Super Admin.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                abort(403, self::DENIED);
            }

            return redirect()->route('admin.login')->withErrors(['email' => 'Your account is inactive or blocked. Please contact the Super Admin.']);
        }

        if (! app(AccessService::class)->hasAnyAccess($user)) {
            abort(403, self::DENIED);
        }

        if ($user->must_change_password && ! $request->routeIs('admin.password.force', 'admin.password.force.update', 'admin.logout')) {
            return $request->expectsJson() ? abort(403, 'Password change required.') : redirect()->route('admin.password.force');
        }

        return $next($request);
    }
}
