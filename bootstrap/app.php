<?php

use App\Http\Middleware\ApiKeyMiddleware;
use App\Http\Middleware\CareerCors;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Responses\QuotationErrorResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(CareerCors::class);
        $middleware->alias(['api.key' => ApiKeyMiddleware::class]);

        // Every request under /api is treated as "Accept: application/json".
        $middleware->api(prepend: [ForceJsonResponse::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->is('api/v1', 'api/v1/*')) {
                return QuotationErrorResponse::render($exception);
            }
        });
        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->is('api/careers/applications') && (! $exception instanceof ValidationException) && (! $exception instanceof HttpExceptionInterface || $exception->getStatusCode() >= 500)) {
                Log::error('Career submission failed', ['error_type' => $exception::class, 'error_code' => $exception->getCode(), 'file' => $exception->getFile(), 'line' => $exception->getLine()]);

                return response()->json(['message' => 'Erreur serveur'], 500);
            }
        });
        $exceptions->dontReportWhen(fn (Throwable $exception) => request()->is('api/careers/applications'));
        // Errors (401, 403, 404, 422, 500...) on /api/* are always JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    })
    ->create();
