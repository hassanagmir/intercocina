<?php

namespace App\Http\Responses;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class QuotationErrorResponse
{
    public static function render(Throwable $exception): JsonResponse
    {
        $status = match (true) {
            $exception instanceof ValidationException => 422,
            $exception instanceof AuthenticationException => 401,
            $exception instanceof AuthorizationException => 403,
            $exception instanceof ModelNotFoundException => 404,
            $exception instanceof QueryException && in_array($exception->errorInfo[0] ?? '', ['23000', '23503', '23505']) => 409,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };
        $message = match ($status) {
            401 => 'Unauthenticated.', 403 => 'Forbidden.', 404 => 'Resource not found.',
            409 => 'The operation conflicts with existing or related records.',
            422 => 'Validation failed.', 500 => 'An internal server error occurred.',
            default => 'Request failed.',
        };

        return response()->json(['message' => $message, 'errors' => $exception instanceof ValidationException ? $exception->errors() : (object) []], $status);
    }
}
