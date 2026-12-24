<?php

namespace App\Providers;

use App\AuditLogger;
use App\Jobs\SendEnquiryConfirmation;
use App\Jobs\SendPasswordResetEmail;
use App\Models\User;
use Godruoyi\Snowflake\LaravelSequenceResolver;
use Godruoyi\Snowflake\Snowflake;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Queue;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Snowflake::class, function ($app): Snowflake {
            $resolver = (new LaravelSequenceResolver($app->make('cache.store')))
                ->setCachePrefix('enquiry-snowflake:'.config('snowflake.datacenter_id').':'.config('snowflake.worker_id').':');

            return (new Snowflake(config('snowflake.datacenter_id'), config('snowflake.worker_id')))
                ->setStartTimeStamp(1767225600000)
                ->setSequenceResolver($resolver);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->is_admin === true);
        foreach ([Login::class => 'auth.login', Failed::class => 'auth.failed', Logout::class => 'auth.logout', Lockout::class => 'auth.lockout', PasswordReset::class => 'auth.password_reset'] as $eventClass => $name) {
            Event::listen($eventClass, function ($event) use ($name): void {
                AuditLogger::event($name, ['actor_id' => isset($event->user) ? $event->user?->getAuthIdentifier() : null], in_array($name, ['auth.failed', 'auth.lockout'], true) ? 'warning' : 'info');
            });
        }
        // Public bundles are served from the same origin, even behind TLS termination.
        Vite::createAssetPathsUsing(fn (string $path): string => '/'.ltrim($path, '/'));
        $this->registerQueueAudit();
    }

    private function registerQueueAudit(): void
    {
        $jobs = [SendEnquiryConfirmation::class, SendPasswordResetEmail::class];
        Queue::createPayloadUsing(fn ($connection, $queue, array $payload): array => in_array($payload['displayName'] ?? null, $jobs, true) ? ['audit_request_id' => AuditLogger::requestId()] : []);
        foreach ([JobProcessing::class, JobProcessed::class, JobFailed::class] as $eventClass) {
            Event::listen($eventClass, function ($event) use ($jobs): void {
                $name = $event->job->resolveName();
                if (! in_array($name, $jobs, true)) {
                    return;
                }
                $attributes = request()->attributes;
                $id = $event->job->payload()['audit_request_id'] ?? AuditLogger::requestId();
                if ($event instanceof JobProcessing) {
                    $attributes->set('audit.request_id', $id);
                    $attributes->set('audit.queue_handled', false);
                    $attributes->set('audit.queue_failed', false);

                    return;
                }
                $context = ['request_id' => $id, 'actor_id' => null, 'job_type' => class_basename($name), 'attempt' => $event->job->attempts()];
                if ($event instanceof JobFailed && ! $attributes->get('audit.queue_failed')) {
                    AuditLogger::event('queue.failed', [...$context, ...AuditLogger::exceptionContext($event->exception), 'outcome' => 'initialization_failed'], 'error');
                } elseif ($event instanceof JobProcessed && ! $attributes->get('audit.queue_handled')) {
                    AuditLogger::event('queue.skipped', [...$context, 'outcome' => 'model_unavailable']);
                }
                $attributes->remove('audit.queue_handled');
                $attributes->remove('audit.queue_failed');
                if (! $attributes->has('audit.started')) {
                    $attributes->remove('audit.request_id');
                }
            });
        }
    }
}
