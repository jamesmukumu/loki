<?php

namespace App\Http\Middleware;

use App\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

class AuditRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up') || $request->is('build/*', 'images/*', 'favicon.ico')) {
            return $next($request);
        }
        $request->attributes->set('audit.started', hrtime(true));
        AuditLogger::requestId($request);
        AuditLogger::event('request.started', ['method' => $request->method()]);
        $response = $next($request);
        self::finish($request, $response);

        return $response;
    }

    public static function finish(Request $request, Response $response): void
    {
        if (! $request->attributes->has('audit.started') || $request->attributes->get('audit.finished')) {
            return;
        }
        $request->attributes->set('audit.finished', true);
        $id = AuditLogger::requestId($request);
        $response->headers->set('X-Request-ID', $id);
        $status = $request->attributes->get('audit.failure_status', $response->getStatusCode());
        $uploads = [];
        foreach (array_slice($request->allFiles(), 0, 10) as $file) {
            if ($file instanceof UploadedFile) {
                $uploads[] = AuditLogger::uploadContext($file);
            }
        }
        $context = [
            'method' => $request->method(), 'status' => $status,
            'outcome' => $status >= 400 ? 'rejected' : 'completed',
            'duration_ms' => round((hrtime(true) - $request->attributes->get('audit.started')) / 1000000, 2),
            'payload' => $request->input(), 'uploads' => $uploads,
            'validation_fields' => $request->attributes->get('audit.validation_fields', []),
            ...$request->attributes->get('audit.exception', []),
        ];
        AuditLogger::event($status >= 500 ? 'request.failed' : ($status >= 400 ? 'request.rejected' : 'request.completed'), $context, $status >= 500 ? 'error' : ($status >= 400 ? 'warning' : 'info'));
    }
}
