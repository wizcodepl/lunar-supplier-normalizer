<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Laravel;

use Illuminate\Support\ServiceProvider;

class PipeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/laravel-pipe.php', 'laravel-pipe');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                RunCommand::class,
                MakePipeCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../../config/laravel-pipe.php' => config_path('laravel-pipe.php'),
            ], 'laravel-pipe-config');
        }
    }
}
