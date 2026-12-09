<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['identity', 'documents', 'identity_front', 'identity_back', 'birth_certificate', 'verification_token', 'password', 'password_confirmation', 'current_password']);
        $exceptions->report(function (QueryException $exception) {
            // QueryException messages include SQL bindings, which may contain personal information.
            Log::error('Database operation failed', [
                'sql_state' => $exception->errorInfo[0] ?? 'unknown',
            ]);

            return false;
        });
    })->create();
