<?php

use App\Http\Middleware\EnsureFamilyScope;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\LogRequest;
use App\Http\Middleware\PreventApiCaching;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SecurityHeaders::class,
            LogRequest::class,
        ]);

        $middleware->api(append: [
            LogRequest::class,
            PreventApiCaching::class,
        ]);

        $middleware->api(prepend: [
            ThrottleRequests::class.':60,1',
        ]);

        $middleware->alias([
            'throttle' => ThrottleRequests::class,
            'family.scope' => EnsureFamilyScope::class,
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($exception instanceof HttpExceptionInterface
                || $exception instanceof ValidationException
                || $exception instanceof AuthenticationException) {
                return null;
            }

            report($exception);

            if ($request->expectsJson() || $request->is('livewire/*')) {
                return response()->json([
                    'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.',
                ], 500);
            }

            return response()->view('errors.generic', status: 500);
        });
    })->create();
