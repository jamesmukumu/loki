<?php

namespace App\Providers;

use Godruoyi\Snowflake\LaravelSequenceResolver;
use Godruoyi\Snowflake\Snowflake;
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
        Vite::prefetch(concurrency: 3);
    }
}
