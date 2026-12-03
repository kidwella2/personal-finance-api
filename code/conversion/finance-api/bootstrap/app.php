<?php

use App\Http\Middleware\HandleFinanceRouting;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(HandleFinanceRouting::class);
        $middleware->redirectGuestsTo(null);
        $middleware->remove([TrimStrings::class, ConvertEmptyStringsToNull::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => true);
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return response()->json([
                'error' => $request->bearerToken() ? 'Invalid or expired token' : 'Bearer token required',
            ], 401);
        });
        $exceptions->render(function (MethodNotAllowedHttpException $exception, Request $request) {
            if ($request->is('login')) {
                return response()->json(['error' => 'Method not allowed. Use POST.'], 405);
            }

            $methods = array_filter(explode(', ', $exception->getHeaders()['Allow'] ?? ''), fn ($method) => $method !== 'HEAD');

            return response()->json(['success' => false, 'error' => 'Method not allowed'], 405, [
                'Allow' => implode(', ', $methods),
            ]);
        });
        $exceptions->render(fn (NotFoundHttpException $exception) => response()->json([
            'success' => false, 'error' => 'Resource not found',
        ], 404));
    })->create();
