<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Laravel;

use Illuminate\Support\ServiceProvider;

class NormalizerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/lunar-product-normalizer.php', 'lunar-product-normalizer');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../../config/lunar-product-normalizer.php' => config_path('lunar-product-normalizer.php'),
            ], 'lunar-product-normalizer-config');
        }
    }
}
