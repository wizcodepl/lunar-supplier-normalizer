<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Laravel;

use Orchestra\Testbench\TestCase;
use WizcodePl\LunarProductNormalizer\Laravel\NormalizerServiceProvider;
use WizcodePl\LunarProductNormalizer\State;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\IterableDriver;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\NullRouter;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\PassthroughRouter;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages\Append1Stage;

class SyncCommandTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [NormalizerServiceProvider::class];
    }

    public function test_fails_when_driver_name_not_registered(): void
    {
        $this->artisan('normalizer:sync', ['driver' => 'nope'])
            ->expectsOutputToContain('Driver [nope] is not registered')
            ->assertExitCode(1);
    }

    public function test_fails_when_driver_class_does_not_exist(): void
    {
        config()->set('lunar-product-normalizer.drivers.ghost', 'NonExistent\\GhostDriver');

        $this->artisan('normalizer:sync', ['driver' => 'ghost'])
            ->expectsOutputToContain('non-existent class')
            ->assertExitCode(1);
    }

    public function test_fails_when_driver_class_does_not_extend_abstract_driver(): void
    {
        config()->set('lunar-product-normalizer.drivers.bad', \stdClass::class);

        $this->artisan('normalizer:sync', ['driver' => 'bad'])
            ->expectsOutputToContain('must extend')
            ->assertExitCode(1);
    }

    public function test_runs_registered_driver_and_prints_stats(): void
    {
        // Bind driver przez container — IterableDriver potrzebuje router + states.
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $router = new PassthroughRouter($pipeline);
        $states = [
            new State(['id' => 1, 'log' => []]),
            new State(['id' => 2, 'log' => []]),
        ];

        $this->app->bind(IterableDriver::class, fn () => new IterableDriver($router, $states));
        config()->set('lunar-product-normalizer.drivers.test', IterableDriver::class);

        $this->artisan('normalizer:sync', ['driver' => 'test'])
            ->expectsOutputToContain('Running driver [test]')
            ->expectsOutputToContain('Processed: 2')
            ->assertExitCode(0);
    }

    public function test_respects_limit_option(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $router = new PassthroughRouter($pipeline);

        $generator = (function () {
            for ($i = 1; $i <= 100; $i++) {
                yield new State(['id' => $i, 'log' => []]);
            }
        })();

        $this->app->bind(IterableDriver::class, fn () => new IterableDriver($router, $generator));
        config()->set('lunar-product-normalizer.drivers.test', IterableDriver::class);

        $this->artisan('normalizer:sync', ['driver' => 'test', '--limit' => 5])
            ->expectsOutputToContain('Processed: 5')
            ->assertExitCode(0);
    }

    public function test_handles_empty_driver_list(): void
    {
        $router = new NullRouter;
        $this->app->bind(IterableDriver::class, fn () => new IterableDriver($router, []));
        config()->set('lunar-product-normalizer.drivers.empty', IterableDriver::class);

        $this->artisan('normalizer:sync', ['driver' => 'empty'])
            ->expectsOutputToContain('Processed: 0')
            ->assertExitCode(0);
    }
}
