<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind a reverse proxy (nginx, and in front of that a Cloudflare
        // Tunnel) — trust its forwarded headers so url()/route() and signed
        // links resolve to the real https:// public host, not the internal
        // plain-http address the proxy forwards to.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // This is a token API with no session-based "login" route to redirect to.
        // Without this, Laravel's default guest-redirect logic throws a
        // RouteNotFoundException (500) for any unauthenticated request that
        // doesn't explicitly send `Accept: application/json`.
        $exceptions->render(function (AuthenticationException $e, $request) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        });

        // EnsureEmailIsVerified aborts with this exact English message — translate it and flag
        // it distinctly so the frontend can tell "not verified yet" apart from an ordinary 403.
        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() === 403 && $e->getMessage() === 'Your email address is not verified.') {
                return response()->json([
                    'message' => 'Debes verificar tu email antes de continuar.',
                    'email_verification_required' => true,
                ], 403);
            }
        });
    })->create();
