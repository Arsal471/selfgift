<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\UseOwnTimezone;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->authenticateSessions();
        $middleware->web(append: [SecurityHeaders::class, UseOwnTimezone::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The usual message repeats the values, and those are people's private notes.
        $exceptions->report(function (QueryException $e) {
            Log::error('Database error '.$e->getCode(), [
                'sql' => $e->getSql(),
                'driver_code' => $e->errorInfo[1] ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
