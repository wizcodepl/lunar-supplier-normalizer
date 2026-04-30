<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Laravel;

use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Orchestra\Testbench\TestCase;
use WizcodePl\LaravelPipe\Laravel\PipeServiceProvider;
use WizcodePl\LaravelPipe\State;
use WizcodePl\LaravelPipe\Tests\Fixtures\IterableDriver;
use WizcodePl\LaravelPipe\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LaravelPipe\Tests\Fixtures\Stages\Append1Stage;
use WizcodePl\LaravelPipe\Tests\Fixtures\Stages\FailingStage;

class SyncCommandTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [PipeServiceProvider::class];
    }

    public function test_fails_when_driver_name_not_registered(): void
    {
        $this->artisan('pipe:sync', ['driver' => 'nope'])
            ->expectsOutputToContain('Driver [nope] is not registered')
            ->assertExitCode(1);
    }

    public function test_fails_when_driver_class_does_not_exist(): void
    {
        config()->set('laravel-pipe.drivers.ghost', 'NonExistent\\GhostDriver');

        $this->artisan('pipe:sync', ['driver' => 'ghost'])
            ->expectsOutputToContain('non-existent class')
            ->assertExitCode(1);
    }

    public function test_fails_when_driver_class_does_not_extend_abstract_driver(): void
    {
        config()->set('laravel-pipe.drivers.bad', \stdClass::class);

        $this->artisan('pipe:sync', ['driver' => 'bad'])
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
        config()->set('laravel-pipe.drivers.test', IterableDriver::class);

        $this->artisan('pipe:sync', ['driver' => 'test'])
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
        config()->set('laravel-pipe.drivers.test', IterableDriver::class);

        $this->artisan('pipe:sync', ['driver' => 'test', '--limit' => 5])
            ->expectsOutputToContain('Processed: 5')
            ->assertExitCode(0);
    }

    public function test_handles_empty_state_stream(): void
    {
        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => null, []));
        config()->set('laravel-pipe.drivers.empty', IterableDriver::class);

        $this->artisan('pipe:sync', ['driver' => 'empty'])
            ->expectsOutputToContain('Processed: 0')
            ->assertExitCode(0);
    }

    public function test_xlsx_report_channel_writes_stats_and_details_sheets(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, FailingStage::class]);
        $states = [
            new State(['id' => 1, 'log' => []]),
            new State(['id' => 2, 'log' => []]),
        ];

        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => $pipeline, $states));
        config()->set('laravel-pipe.drivers.test', IterableDriver::class);

        $directory = sys_get_temp_dir().'/lsn-report-'.uniqid();
        config()->set('laravel-pipe.reports.xlsx.directory', $directory);

        $this->artisan('pipe:sync', ['driver' => 'test', '--report' => 'xlsx'])
            ->expectsOutputToContain('Report sent via [xlsx]')
            ->assertExitCode(0);

        $files = glob($directory.'/test-*.xlsx');
        $this->assertNotEmpty($files);

        $sheets = self::readXlsx($files[0]);
        $this->assertSame(['Stats', 'Details'], array_keys($sheets));
        $this->assertSame(['Stage', 'Entered', 'Succeeded', 'Failed', 'Duration (s)'], $sheets['Stats'][0]);
        $this->assertSame(['stage', 'sku', 'message'], $sheets['Details'][0]);
        $this->assertCount(3, $sheets['Details']);
        $this->assertSame('FailingStage', $sheets['Details'][1][0]);
        $this->assertSame('failed via state', $sheets['Details'][1][2]);

        foreach ($files as $file) {
            unlink($file);
        }
        rmdir($directory);
    }

    public function test_warns_on_unknown_report_channel(): void
    {
        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => null, []));
        config()->set('laravel-pipe.drivers.empty', IterableDriver::class);

        $this->artisan('pipe:sync', ['driver' => 'empty', '--report' => 'nope'])
            ->expectsOutputToContain('Report channel [nope] is not registered')
            ->assertExitCode(1);
    }

    public function test_does_not_dispatch_report_when_flag_not_passed(): void
    {
        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => null, []));
        config()->set('laravel-pipe.drivers.empty', IterableDriver::class);

        $this->artisan('pipe:sync', ['driver' => 'empty'])
            ->doesntExpectOutputToContain('Report sent')
            ->assertExitCode(0);
    }

    /**
     * @return array<string, array<int, array<int, mixed>>>
     */
    private static function readXlsx(string $path): array
    {
        $reader = new XlsxReader;
        $reader->open($path);

        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            $sheets[$sheet->getName()] = $rows;
        }

        $reader->close();

        return $sheets;
    }
}
