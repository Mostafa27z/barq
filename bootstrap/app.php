<?php

use App\Exceptions\BookingStateException;
use App\Exceptions\SeatConflictException;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetApiLocale;
use App\Services\BookingService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->api(prepend: [
            SetApiLocale::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            if ($request->is('api/*')) {
                return true;
            }

            return $request->expectsJson();
        });

        $exceptions->render(function (SeatConflictException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            app()->setLocale(SetApiLocale::resolveLocale($request));

            $seatsMap = app(BookingService::class)->getTripSeats($e->trip);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [
                    'code' => SeatConflictException::ERROR_CODE,
                    'leg' => $e->leg,
                    'unavailable_seats' => $e->unavailableSeats,
                    'seats' => $seatsMap,
                ],
            ], 409);
        });

        $exceptions->render(function (BookingStateException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            app()->setLocale(SetApiLocale::resolveLocale($request));

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [
                    'code' => $e->errorCode,
                ],
            ], $e->status);
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            app()->setLocale(SetApiLocale::resolveLocale($request));

            return response()->json([
                'success' => false,
                'message' => __('api.validation_error'),
                'errors' => $e->errors(),
            ], $e->status);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            app()->setLocale(SetApiLocale::resolveLocale($request));

            return response()->json([
                'success' => false,
                'message' => __('api.unauthenticated'),
            ], 401);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            app()->setLocale(SetApiLocale::resolveLocale($request));

            return response()->json([
                'success' => false,
                'message' => __('api.forbidden'),
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            app()->setLocale(SetApiLocale::resolveLocale($request));

            return response()->json([
                'success' => false,
                'message' => __('api.not_found'),
            ], 404);
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            app()->setLocale(SetApiLocale::resolveLocale($request));

            return response()->json([
                'success' => false,
                'message' => __('api.method_not_allowed'),
            ], 405);
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            app()->setLocale(SetApiLocale::resolveLocale($request));

            return response()->json([
                'success' => false,
                'message' => __('api.too_many_requests'),
            ], 429, $e->getHeaders());
        });
    })->create();
