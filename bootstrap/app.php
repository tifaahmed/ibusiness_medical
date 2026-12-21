<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\Illuminate\Http\Middleware\HandleCors::class);

        $middleware->web(append: [
            \App\Http\Middleware\NormalizeCardNumberInput::class,
            \App\Http\Middleware\ShrinkUploadedImages::class,
            \App\Http\Middleware\AttachErrorDebug::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\ShareUserPermissions::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\CacheControl::class,
        ]);

        $middleware->api(append: [\App\Http\Middleware\NormalizeCardNumberInput::class, \App\Http\Middleware\ShrinkUploadedImages::class]);

        // Global (not in the api group) so it also sees 401s from auth, 429s from throttles and 404s for unknown URLs.
        $middleware->append(\App\Http\Middleware\LogApiFailures::class);

        // Debug trail of mobile-app calls; does nothing unless MOBILE_API_DEBUG=true.
        $middleware->append(\App\Http\Middleware\LogMobileApiRequests::class);

        $middleware->alias([
            'primary.member' => \App\Http\Middleware\EnsurePrimaryMember::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            \Illuminate\Support\Facades\Log::warning('404 Not Found', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'user_id' => $request->user()?->id,
                'user_email' => $request->user()?->email,
                'referer' => $request->header('referer'),
                'ip' => $request->ip(),
            ]);
        });
    })->create();
