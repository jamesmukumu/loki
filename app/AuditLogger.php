<?php

namespace App;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class AuditLogger
{
    public const EVENTS = ['request.started', 'request.completed', 'request.rejected', 'request.failed', 'exception.reported', 'auth.login', 'auth.failed', 'auth.logout', 'auth.lockout', 'auth.password_reset', 'auth.password_changed', 'auth.reset_requested', 'enquiry.created', 'consultation.updated', 'contact.saved', 'service.saved', 'service.deleted', 'service.publication', 'partner.saved', 'partner.deleted', 'partner.publication', 'profile.updated', 'profile.deleted', 'upload.saved', 'upload.failed', 'upload.cleanup_failed', 'queue.processing', 'queue.completed', 'queue.skipped', 'queue.retrying', 'queue.failed', 'monitoring.smoke'];

    public static function requestId(?Request $request = null): string
    {
        $request ??= app()->bound('request') ? request() : null;
        $id = $request?->attributes->get('audit.request_id');
        if (! is_string($id)) {
            $id = (string) Str::uuid();
            $request?->attributes->set('audit.request_id', $id);
        }

        return $id;
    }

    public static function event(string $event, array $context = [], string $level = 'info'): void
    {
        if (! in_array($event, self::EVENTS, true)) {
            return;
        }
        try {
            $request = app()->bound('request') ? request() : null;
            $guard = app('auth')->guard();
            $record = [
                'schema_version' => 1, 'event' => $event, 'level' => in_array($level, ['info', 'warning', 'error'], true) ? $level : 'info',
                'timestamp' => now()->utc()->toIso8601String(), 'request_id' => self::requestId($request),
                'actor_id' => $guard->hasUser() ? $guard->user()?->getAuthIdentifier() : null,
                'route' => $request?->route()?->getName() ?? $request?->route()?->uri(),
            ];
            foreach (['request_id', 'actor_id', 'resource_id', 'resource_type', 'outcome', 'status', 'duration_ms', 'method', 'exception', 'sqlstate', 'job_type', 'attempt', 'validation_fields', 'changed_fields', 'payload', 'uploads'] as $key) {
                if (array_key_exists($key, $context)) {
                    $value = $context[$key];
                    $record[$key] = match ($key) {
                        'payload' => AuditSanitizer::payload(is_array($value) ? $value : [], $record['route']),
                        'uploads' => array_map(fn ($upload): array => is_array($upload) ? [
                            'bytes' => is_int($upload['bytes'] ?? null) ? max(0, $upload['bytes']) : null,
                            'mime' => in_array($upload['mime'] ?? null, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) ? $upload['mime'] : 'other',
                            'valid' => ($upload['valid'] ?? false) === true,
                        ] : [], array_slice(is_array($value) ? $value : [], 0, 10)),
                        default => self::safeValue($value),
                    };
                }
            }
            if (! Str::isUuid((string) $record['request_id'])) {
                $record['request_id'] = (string) Str::uuid();
            }
            foreach (['actor_id', 'resource_id'] as $idKey) {
                if (isset($record[$idKey])) {
                    $record[$idKey] = preg_match('/^[0-9]{1,19}$/D', (string) $record[$idKey]) ? (string) $record[$idKey] : null;
                }
            }
            if (isset($record['payload'])) {
                $record['payload_field_count'] = count($record['payload']);
                $record['redacted_field_count'] = count(array_filter($record['payload'], fn ($value): bool => is_array($value) && ($value['redacted'] ?? false)));
            }
            if (strlen(json_encode($record, JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR)) > AuditSanitizer::MAX_EVENT_BYTES) {
                $record['payload'] = ['truncated' => true];
                $record['uploads'] = [];
            }
            Log::channel('audit')->log($record['level'], $event, $record);
        } catch (Throwable) {
            error_log('audit.logging_failed');
        }
    }

    private static function safeValue(mixed $value): mixed
    {
        if (is_string($value)) {
            return AuditSanitizer::text($value);
        }
        if (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
            return $value;
        }
        if (is_array($value)) {
            return array_map(fn ($field): string => is_string($field) && preg_match('/^[a-z0-9_.*]{1,80}$/D', $field) ? $field : '[redacted]', array_slice(array_values($value), 0, 30));
        }

        return '[redacted]';
    }

    public static function exceptionContext(Throwable $exception): array
    {
        $class = $exception::class;
        $allowed = ['RuntimeException', 'TypeError', 'Error', 'ErrorException', 'InvalidArgumentException', 'LogicException', 'PDOException', 'Illuminate\\Database\\QueryException', 'Illuminate\\Filesystem\\FilesystemException'];
        $context = ['exception' => in_array($class, $allowed, true) ? $class : 'ApplicationException'];
        if ($exception instanceof QueryException) {
            $state = $exception->errorInfo[0] ?? null;
            if (is_string($state) && preg_match('/^[A-Z0-9]{5}$/D', $state)) {
                $context['sqlstate'] = $state;
            }
        }

        return $context;
    }

    public static function rejected(Request $request, Throwable $exception, int $status): void
    {
        $status = match (true) {
            $exception instanceof ValidationException => 422,
            $exception instanceof AuthenticationException => 401,
            $exception instanceof AuthorizationException => 403,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => $status,
        };
        $request->attributes->set('audit.failure_status', $status);
        if ($exception instanceof ValidationException) {
            $request->attributes->set('audit.validation_fields', array_keys($exception->errors()));
        }
        $request->attributes->set('audit.exception', self::exceptionContext($exception));
    }

    public static function uploadContext(UploadedFile $file): array
    {
        try {
            $mime = $file->getMimeType();

            return ['bytes' => $file->getSize(), 'mime' => in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) ? $mime : 'other', 'valid' => $file->isValid()];
        } catch (Throwable) {
            return ['valid' => false];
        }
    }

    public static function saved(string $event, Model $model): void
    {
        self::event($event, [
            'resource_type' => $model->getTable(), 'resource_id' => $model->getKey(),
            'outcome' => $model->wasRecentlyCreated ? 'created' : ($model->wasChanged() ? 'updated' : 'unchanged'),
            'changed_fields' => array_keys($model->getChanges()),
        ]);
    }
}
