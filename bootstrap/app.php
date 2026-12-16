<?php

use App\Http\Middleware\EnsureStaffAccess;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Services\ActivityLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => EnsureStaffAccess::class, 'perm' => \App\Http\Middleware\RequirePermission::class]);
        $middleware->appendToGroup('web', [SetLocale::class, SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        // Behind cPanel / reverse proxies; set TRUSTED_PROXIES in .env if needed.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ?: null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every denied request by a signed-in user is recorded; JSON callers get the standard message with HTTP 403.
        $exceptions->render(function (\Throwable $e, Request $request) {
            $denied = $e instanceof AuthorizationException || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 403);
            if (! $denied) {
                return null;
            }
            if ($request->user()) {
                try {
                    ActivityLogger::log('access.denied', null, [], ['method' => $request->method(), 'path' => $request->path()], 'denied');
                } catch (\Throwable) {
                }
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => EnsureStaffAccess::DENIED], 403);
            }

            return response()->view('errors.403', ['message' => EnsureStaffAccess::DENIED], 403);
        });
    })->create();
