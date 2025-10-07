<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

use Illuminate\Foundation\Http\Exceptions\MaintenanceModeException;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;

// use Throwable;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__ . '/../routes/web.php',
            __DIR__ . '/../routes/web/admin.php',
            __DIR__ . '/../routes/v1/reseller.php',
            __DIR__ . '/../routes/v1/customer.php',
        ],
        api: [
            __DIR__ . '/../routes/api.php',
            __DIR__ . '/../routes/v1/api.php',
            __DIR__ . '/../routes/v1/customer.php',
        ],
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'guest'               => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'role'                => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'          => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission'  => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'cache.api'           => \App\Http\Middleware\CacheApiResponse::class,
            'force.json'          => \App\Http\Middleware\ForceJsonResponse::class,
        ]);

        // Ensure API group always negotiates JSON
        $middleware->appendToGroup('api', \App\Http\Middleware\ForceJsonResponse::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $json = function (bool $api, string $code, string $message, int $status, array $extra = []) {
            if (!$api) return null;
            $payload = array_filter(array_merge([
                'success' => false,
                'code'    => $code,
                'message' => $message,
            ], $extra), fn($v) => !is_null($v));
            return response()->json($payload, $status);
        };

        // 422 Validation
        $exceptions->render(function (ValidationException $e, Request $r) use ($json) {
            return $json($r->is('api/*'), 'VALIDATION_ERROR', 'The given data was invalid.', 422, [
                'errors' => $e->errors(),
            ]);
        });

        // 401 Unauthenticated
        $exceptions->render(function (AuthenticationException $e, Request $r) use ($json) {
            return $json($r->is('api/*'), 'UNAUTHENTICATED', $e->getMessage() ?: 'Unauthenticated.', 401);
        });

        // 403 Forbidden
        $exceptions->render(function (AuthorizationException $e, Request $r) use ($json) {
            return $json($r->is('api/*'), 'FORBIDDEN', $e->getMessage() ?: 'You do not have permission to access this resource.', 403);
        });

        // 404 Model not found
        $exceptions->render(function (ModelNotFoundException $e, Request $r) use ($json) {
            $model = class_basename($e->getModel());
            return $json($r->is('api/*'), 'RESOURCE_NOT_FOUND', "{$model} not found.", 404);
        });

        // 404 Route not found
        $exceptions->render(function (NotFoundHttpException $e, Request $r) use ($json) {
            return $json($r->is('api/*'), 'ROUTE_NOT_FOUND', 'Resource not found.', 404);
        });

        // 405 Method not allowed
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $r) use ($json) {
            return $json($r->is('api/*'), 'METHOD_NOT_ALLOWED', 'HTTP method not allowed for this route.', 405);
        });

        // 429 Too many requests
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $r) use ($json) {
            return $json($r->is('api/*'), 'TOO_MANY_REQUESTS', 'Too many requests. Please try again later.', 429);
        });

        // 500 Database/Query
        $exceptions->render(function (QueryException $e, Request $r) use ($json) {
            $debug = (bool) config('app.debug');
            return $json($r->is('api/*'), 'DATABASE_ERROR', $debug ? $e->getMessage() : 'A database error occurred.', 500);
        });

        // 503 Maintenance mode
        $exceptions->render(function (MaintenanceModeException $e, Request $r) use ($json) {
            return $json($r->is('api/*'), 'SERVICE_UNAVAILABLE', 'Service is temporarily unavailable for maintenance.', 503);
        });

        // Generic HttpException (abort(400), abort(503)...)
        $exceptions->render(function (HttpException $e, Request $r) use ($json) {
            $status  = $e->getStatusCode();
            $message = $e->getMessage() ?: 'HTTP error.';
            $code    = $status >= 400 && $status < 500 ? 'HTTP_CLIENT_ERROR' : 'HTTP_SERVER_ERROR';
            return $json($r->is('api/*'), $code, $message, $status);
        });

        // 400 Suspicious operation
        $exceptions->render(function (SuspiciousOperationException $e, Request $r) use ($json) {
            return $json($r->is('api/*'), 'BAD_REQUEST', 'Bad request.', 400);
        });

        // Catch-all: 500 with optional trace in debug
        $exceptions->render(function (Throwable $e, Request $r) use ($json) {
            $debug = (bool) config('app.debug');

            return $json(
                $r->is('api/*'),
                'INTERNAL_SERVER_ERROR',
                $debug ? ($e->getMessage() ?: 'Server error.') : 'Server error.',
                500,
                $debug ? ['trace' => collect($e->getTrace())->take(5)->values()] : []
            );
        });
    })
    ->create();
