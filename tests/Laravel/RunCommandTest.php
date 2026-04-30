<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Laravel;

use Orchestra\Testbench\TestCase;
use WizcodePl\LaravelPipe\Item;
use WizcodePl\LaravelPipe\Laravel\PipeServiceProvider;
use WizcodePl\LaravelPipe\Tests\Fixtures\IterableDriver;
use WizcodePl\LaravelPipe\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LaravelPipe\Tests\Fixtures\Stages\Append1Stage;

class RunCommandTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [PipeServiceProvider::class];
    }

    public function test_fails_when_driver_name_not_registered(): void
    {
        $this->artisan('pipe:run', ['driver' => 'nope'])
            ->expectsOutputToContain('Driver [nope] is not registered')
            ->assertExitCode(1);
    }

    public function test_fails_when_driver_class_does_not_exist(): void
    {
        config()->set('laravel-pipe.drivers.ghost', 'NonExistent\\GhostDriver');

        $this->artisan('pipe:run', ['driver' => 'ghost'])
            ->expectsOutputToContain('non-existent class')
            ->assertExitCode(1);
    }

    public function test_fails_when_driver_class_does_not_extend_abstract_driver(): void
    {
        config()->set('laravel-pipe.drivers.bad', \stdClass::class);

        $this->artisan('pipe:run', ['driver' => 'bad'])
            ->expectsOutputToContain('must extend')
            ->assertExitCode(1);
    }

    public function test_runs_registered_driver_and_prints_stats(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $items = [
            new Item(['id' => 1, 'log' => []]),
            new Item(['id' => 2, 'log' => []]),
        ];

        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => $pipeline, $items));
        config()->set('laravel-pipe.drivers.test', IterableDriver::class);

        $this->artisan('pipe:run', ['driver' => 'test'])
            ->expectsOutputToContain('Running driver [test]')
            ->expectsOutputToContain('Processed: 2')
            ->assertExitCode(0);
    }

    public function test_respects_limit_option(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);

        $generator = (function () {
            for ($i = 1; $i <= 100; $i++) {
                yield new Item(['id' => $i, 'log' => []]);
            }
        })();

        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => $pipeline, $generator));
        config()->set('laravel-pipe.drivers.test', IterableDriver::class);

        $this->artisan('pipe:run', ['driver' => 'test', '--limit' => 5])
            ->expectsOutputToContain('Processed: 5')
            ->assertExitCode(0);
    }

    public function test_handles_empty_state_stream(): void
    {
        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => null, []));
        config()->set('laravel-pipe.drivers.empty', IterableDriver::class);

        $this->artisan('pipe:run', ['driver' => 'empty'])
            ->expectsOutputToContain('Processed: 0')
            ->assertExitCode(0);
    }
}
