<?php

use App\Exceptions\GeminiException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (GeminiException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'existing_data_preserved' => true,
                ], 503);
            }
        });

        // Gracefully refresh expired CSRF sessions (e.g. idle mobile tabs or after redeploy)
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if (! $request->expectsJson()) {
                return redirect()->back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->with('status', 'Your session refreshed. Please submit the form again.');
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 419 && ! $request->expectsJson()) {
                return redirect()->back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->with('status', 'Your session refreshed. Please submit the form again.');
            }
        });

        // Redirect logged-in users opening deleted/missing business links to Dashboard instead of raw 404
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->expectsJson() && $request->is('businesses/*') && auth()->check()) {
                return redirect()->route('dashboard')
                    ->with('error', 'That website project was not found or was removed.');
            }
        });
    })->create();
