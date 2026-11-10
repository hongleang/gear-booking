<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Errors other than validation (403, 404, 419, 429, 5xx, ...) never show an
        // error page to signed-in users: they go back to the dashboard with a toast.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            $isRedirectableError = $status >= 400
                && $status !== 401
                && $status !== 422
                && ! ($status >= 500 && config('app.debug'));

            if (
                ! $isRedirectableError
                || $request->expectsJson()
                || ! $request->hasSession()
                || ! $request->user()
                || $request->routeIs('dashboard')
            ) {
                return $response;
            }

            $message = match (true) {
                $status === 403 => 'You do not have permission to do that.',
                $status === 404 => 'The page you requested could not be found.',
                $status === 419 => 'Your session expired. Please try again.',
                $status === 429 => 'Too many requests. Please slow down and try again.',
                $status >= 500 => 'Something went wrong. Please try again.',
                default => 'The request could not be completed.',
            };

            return redirect()
                ->route('dashboard', status: $request->isMethod('GET') ? 302 : 303)
                ->with('error', $message);
        });
    })->create();
