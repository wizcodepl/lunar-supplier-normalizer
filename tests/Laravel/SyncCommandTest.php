<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Laravel;

use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Orchestra\Testbench\TestCase;
use WizcodePl\LunarSupplierNormalizer\Laravel\NormalizerServiceProvider;
use WizcodePl\LunarSupplierNormalizer\State;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\IterableDriver;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\Append1Stage;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\FailingStage;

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

    public function test_xlsx_report_channel_writes_stats_and_details_sheets(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, FailingStage::class]);
        $states = [
            new State(['id' => 1, 'log' => []]),
            new State(['id' => 2, 'log' => []]),
        ];

        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => $pipeline, $states));
        config()->set('lunar-supplier-normalizer.drivers.test', IterableDriver::class);

        $directory = sys_get_temp_dir().'/lsn-report-'.uniqid();
        config()->set('lunar-supplier-normalizer.reports.xlsx.directory', $directory);

        $this->artisan('normalizer:sync', ['driver' => 'test', '--report' => 'xlsx'])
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
        config()->set('lunar-supplier-normalizer.drivers.empty', IterableDriver::class);

        $this->artisan('normalizer:sync', ['driver' => 'empty', '--report' => 'nope'])
            ->expectsOutputToContain('Report channel [nope] is not registered')
            ->assertExitCode(1);
    }

    public function test_does_not_dispatch_report_when_flag_not_passed(): void
    {
        $this->app->bind(IterableDriver::class, fn () => new IterableDriver(fn () => null, []));
        config()->set('lunar-supplier-normalizer.drivers.empty', IterableDriver::class);

        $this->artisan('normalizer:sync', ['driver' => 'empty'])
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
