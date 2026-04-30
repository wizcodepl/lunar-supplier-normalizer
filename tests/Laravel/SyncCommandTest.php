<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Laravel;

use Orchestra\Testbench\TestCase;
use WizcodePl\LunarSupplierNormalizer\Laravel\NormalizerServiceProvider;
use WizcodePl\LunarSupplierNormalizer\State;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\IterableDriver;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\Append1Stage;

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
        config()->set('lunar-supplier-normalizer.drivers.ghost', 'NonExistent\\GhostDriver');

        $this->artisan('normalizer:sync', ['driver' => 'ghost'])
            ->expectsOutputToContain('non-existent class')
            ->assertExitCode(1);
    }

    public function test_fails_when_driver_class_does_not_extend_abstract_driver(): void
    {
        config()->set('lunar-supplier-normalizer.drivers.bad', \stdClass::class);

        $this->artisan('normalizer:sync', ['driver' => 'bad'])
            ->expectsOutputToContain('must extend')
            ->assertExitCode(1);
    }

    public function test_runs_registered_driver_and_prints_stats(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $states = [
            new State(['id' => 1, 'log' => []]),
            new State(['id' => 2, 'log' => []]),
        ];

        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => $pipeline, $states));
        config()->set('lunar-supplier-normalizer.drivers.test', IterableDriver::class);

        $this->artisan('normalizer:sync', ['driver' => 'test'])
            ->expectsOutputToContain('Running driver [test]')
            ->expectsOutputToContain('Processed: 2')
            ->assertExitCode(0);
    }

    public function test_respects_limit_option(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);

        $generator = (function () {
            for ($i = 1; $i <= 100; $i++) {
                yield new State(['id' => $i, 'log' => []]);
            }
        })();

        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => $pipeline, $generator));
        config()->set('lunar-supplier-normalizer.drivers.test', IterableDriver::class);

        $this->artisan('normalizer:sync', ['driver' => 'test', '--limit' => 5])
            ->expectsOutputToContain('Processed: 5')
            ->assertExitCode(0);
    }

    public function test_handles_empty_state_stream(): void
    {
        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => null, []));
        config()->set('lunar-supplier-normalizer.drivers.empty', IterableDriver::class);

        $this->artisan('normalizer:sync', ['driver' => 'empty'])
            ->expectsOutputToContain('Processed: 0')
            ->assertExitCode(0);
    }
}
