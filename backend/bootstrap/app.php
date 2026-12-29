<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Semua error pada /api/* selalu dikembalikan sebagai JSON,
        // termasuk 404, 403, dan 422 dari validasi.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // Semua kegagalan autentikasi API dikembalikan sebagai JSON 401.
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $message = $exception->getMessage();

            if ($message === '' || $message === 'Unauthenticated.') {
                $message = 'Autentikasi diperlukan. Kirim header Authorization: Bearer <token>.';
            }

            return response()->json(['message' => $message], 401);
        });

        // Pesan 404 yang ramah untuk route yang tidak ada atau model yang
        // tidak ditemukan, tanpa membocorkan stack trace. Pesan 404 buatan
        // sendiri (misalnya dari abort(404, '...')) tetap ditampilkan.
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $message = $exception->getMessage();

            $isGenericMessage = $message === ''
                || $exception->getPrevious() instanceof ModelNotFoundException
                || Str::startsWith($message, ['The route ', 'No query results for model']);

            return response()->json([
                'message' => $isGenericMessage
                    ? 'Endpoint atau data yang diminta tidak ditemukan.'
                    : $message,
            ], 404);
        });
    })->create();
