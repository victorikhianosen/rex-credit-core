<?php

namespace App\Exceptions;

use App\Support\SensitiveLogSanitizer;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;


class Handler extends ExceptionHandler
{
    private const PUBLIC_API_ERROR_MESSAGE = 'Something went wrong. Please try again or contact support.';

    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    

    public function render($request, Throwable $exception)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->handleApiException($request, $exception);
        }

        if ($exception instanceof TokenMismatchException) {
            return redirect()->route('login')->with('error', 'Your session has expired. Please login again.');
        }

        return parent::render($request, $exception);
    }

    protected function handleApiException($request, Throwable $exception)
    {
        $requestId = $this->resolveRequestId($request);

        // Validation errors — safe to return field-level detail
        if ($exception instanceof ValidationException) {
            return $this->apiErrorResponse(
                'Validation failed.',
                422,
                'VALIDATION_FAILED',
                $requestId,
                $exception->errors()
            );
        }

        // Auth / access — safe generic messages
        if ($exception instanceof AuthenticationException) {
            return $this->apiErrorResponse('Unauthenticated.', 401, 'UNAUTHENTICATED', $requestId);
        }

        if ($exception instanceof AuthorizationException) {
            return $this->apiErrorResponse('Forbidden.', 403, 'FORBIDDEN', $requestId);
        }

        // The page was open longer than the session, or the browser sent another app's cookie.
        if ($exception instanceof \Illuminate\Session\TokenMismatchException) {
            return $this->apiErrorResponse('Your session expired. Please refresh the page and submit again.', 419, 'SESSION_EXPIRED', $requestId);
        }

        // Resource / route not found
        if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            return $this->apiErrorResponse('Resource not found.', 404, 'NOT_FOUND', $requestId);
        }

        if ($exception instanceof MethodNotAllowedHttpException) {
            return $this->apiErrorResponse('HTTP method not allowed.', 405, 'METHOD_NOT_ALLOWED', $requestId);
        }

        // Named HTTP exceptions (e.g. abort(422, '...'))
        if ($exception instanceof HttpException) {
            $statusCode = $exception->getStatusCode();
            if ($statusCode >= 500) {
                $this->logApiException($request, $exception, $requestId, $statusCode);
            }

            return $this->apiErrorResponse(
                $statusCode >= 500 ? self::PUBLIC_API_ERROR_MESSAGE : $this->safeHttpMessage($statusCode),
                $statusCode,
                $this->httpErrorCode($statusCode),
                $requestId
            );
        }

        // Everything else (QueryException, RuntimeException, etc.)
        // Log the real error but never return SQL / stack traces to the client
        $this->logApiException($request, $exception, $requestId, 500);

        return $this->apiErrorResponse(
            self::PUBLIC_API_ERROR_MESSAGE,
            500,
            $exception instanceof QueryException ? 'DATABASE_ERROR' : 'INTERNAL_ERROR',
            $requestId
        );
    }

    private function apiErrorResponse(
        string $message,
        int $statusCode,
        string $errorCode,
        string $requestId,
        array $errors = []
    ) {
        return response()->json([
            'status' => 'error',
            'message' => $message,
            'error_code' => $errorCode,
            'request_id' => $requestId,
            'errors' => $errors,
        ], $statusCode)->header('X-Request-ID', $requestId);
    }

    private function resolveRequestId($request): string
    {
        $existing = $request->attributes->get('request_id') ?: $request->headers->get('X-Request-ID');

        if (is_string($existing) && preg_match('/^[A-Za-z0-9._-]{8,100}$/', $existing)) {
            $request->attributes->set('request_id', $existing);
            return $existing;
        }

        $requestId = (string) Str::uuid();
        $request->attributes->set('request_id', $requestId);

        return $requestId;
    }

    private function logApiException($request, Throwable $exception, string $requestId, int $statusCode): void
    {
        $context = [
            'request_id' => $requestId,
            'status_code' => $statusCode,
            'method' => $request->method(),
            'url' => $request->url(),
            'route' => optional($request->route())->uri(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'exception' => get_class($exception),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'message' => SensitiveLogSanitizer::sanitizeText($exception->getMessage()),
            'input' => SensitiveLogSanitizer::sanitizeArray(
                $request->except(array_keys($request->files->all()))
            ),
            'query' => SensitiveLogSanitizer::sanitizeArray($request->query()),
            'trace' => $exception->getTraceAsString(),
        ];

        if ($exception instanceof QueryException) {
            $context['sql'] = $exception->getSql();
            $context['bindings'] = SensitiveLogSanitizer::sanitizeArray($exception->getBindings());
        }

        Log::error('Unhandled API exception', $context);
    }

    private function safeHttpMessage(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'Bad request.',
            401 => 'Unauthenticated.',
            403 => 'Forbidden.',
            404 => 'Resource not found.',
            405 => 'HTTP method not allowed.',
            409 => 'Request conflict.',
            419 => 'Session expired.',
            422 => 'Request could not be processed.',
            429 => 'Too many requests. Please try again later.',
            default => 'Request error.',
        };
    }

    private function httpErrorCode(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'BAD_REQUEST',
            401 => 'UNAUTHENTICATED',
            403 => 'FORBIDDEN',
            404 => 'NOT_FOUND',
            405 => 'METHOD_NOT_ALLOWED',
            409 => 'CONFLICT',
            419 => 'SESSION_EXPIRED',
            422 => 'UNPROCESSABLE_ENTITY',
            429 => 'TOO_MANY_REQUESTS',
            default => $statusCode >= 500 ? 'INTERNAL_ERROR' : 'REQUEST_ERROR',
        };
    }
}
