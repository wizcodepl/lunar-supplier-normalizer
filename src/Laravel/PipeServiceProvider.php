<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Laravel;

use Illuminate\Support\ServiceProvider;
use WizcodePl\LaravelPipe\Reports\XlsxReportChannel;

class PipeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/laravel-pipe.php', 'laravel-pipe');

        $this->app->bind(XlsxReportChannel::class, function ($app) {
            $directory = $app['config']->get('laravel-pipe.reports.xlsx.directory')
                ?? storage_path('app/sync-reports');

            return new XlsxReportChannel((string) $directory);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncCommand::class,
                MakePipeCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../../config/laravel-pipe.php' => config_path('laravel-pipe.php'),
            ], 'laravel-pipe-config');
        }
    }
}
