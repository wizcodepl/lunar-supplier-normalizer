<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Laravel;

use Illuminate\Support\ServiceProvider;

class NormalizerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/lunar-supplier-normalizer.php', 'lunar-supplier-normalizer');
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
