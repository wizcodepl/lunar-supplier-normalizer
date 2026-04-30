<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Laravel;

use Illuminate\Support\ServiceProvider;
use WizcodePl\LunarSupplierNormalizer\Reports\XlsxReportChannel;

class NormalizerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/lunar-supplier-normalizer.php', 'lunar-supplier-normalizer');

        $this->app->bind(XlsxReportChannel::class, function ($app) {
            $directory = $app['config']->get('lunar-supplier-normalizer.reports.xlsx.directory')
                ?? storage_path('app/sync-reports');

            return new XlsxReportChannel((string) $directory);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncCommand::class,
                MakeSupplierNormalizerCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../../config/lunar-supplier-normalizer.php' => config_path('lunar-supplier-normalizer.php'),
            ], 'lunar-supplier-normalizer-config');
        }
    }
}
