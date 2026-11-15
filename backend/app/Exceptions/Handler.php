<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $e)
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Requested resource or API endpoint not found.',
                ], 404);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Unauthenticated. Please supply a valid Bearer token.',
                ], 401);
            }

            if ($e instanceof AuthorizationException) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Forbidden. You do not have permission for this action.',
                ], 403);
            }

            if ($e instanceof ValidationException) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Validation error.',
                    'errors'  => $e->errors(),
                ], 422);
            }

            $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
            return response()->json([
                'ok'      => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Internal server error.',
            ], $status);
        }

        return parent::render($request, $e);
    }
}
