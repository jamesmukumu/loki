<?php

use App\AuditLogger;
use App\Http\Middleware\AuditRequests;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AuditRequests::class);
        // Trust the HTTPS scheme only from explicitly configured proxy addresses.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->encryptCookies(except: ['loki-theme']);
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportDuplicates();
        $exceptions->report(function (Throwable $exception): void {
            AuditLogger::event('exception.reported', AuditLogger::exceptionContext($exception), 'error');
        });
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($request->is('profile/photo')) {
                $response->headers->set('Cache-Control', 'private, no-store');
                $response->setVary('Cookie', false);
            }
            AuditLogger::rejected($request, $exception, $response->getStatusCode());
            AuditRequests::finish($request, $response);

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
