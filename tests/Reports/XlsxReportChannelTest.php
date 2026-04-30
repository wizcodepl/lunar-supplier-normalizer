<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Reports;

use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use PHPUnit\Framework\TestCase;
use WizcodePl\LunarSupplierNormalizer\PipelineRun;
use WizcodePl\LunarSupplierNormalizer\Reports\XlsxReportChannel;

class XlsxReportChannelTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/lsn-xlsx-'.uniqid();
    }

    protected function tearDown(): void
    {
        if (! is_dir($this->directory)) {
            return;
        }

        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    public function test_creates_directory_when_missing(): void
    {
        $this->assertDirectoryDoesNotExist($this->directory);

        (new XlsxReportChannel($this->directory))->send(new PipelineRun, 'acme');

        $this->assertDirectoryExists($this->directory);
    }

    public function test_writes_filename_with_driver_and_timestamp(): void
    {
        (new XlsxReportChannel($this->directory))->send(new PipelineRun, 'acme');

        $files = glob($this->directory.'/*.xlsx') ?: [];
        $this->assertCount(1, $files);
        $this->assertMatchesRegularExpression('~/acme-\d{4}-\d{2}-\d{2}_\d{6}\.xlsx$~', $files[0]);
    }

    public function test_stats_sheet_contains_per_stage_rows_and_run_totals(): void
    {
        $run = new PipelineRun;
        $run->entered('App\\Stages\\MapBaseData');
        $run->succeeded('App\\Stages\\MapBaseData');
        $run->stageDuration('App\\Stages\\MapBaseData', 0.012);
        $run->entered('App\\Stages\\ResolveColor');
        $run->failed('App\\Stages\\ResolveColor');
        $run->stageDuration('App\\Stages\\ResolveColor', 0.005);
        $run->processed();
        $run->processed();
        $run->unrouted();
        $run->finish();

        (new XlsxReportChannel($this->directory))->send($run, 'acme');

        $sheets = $this->readWorkbook();

        $this->assertSame(['Stats', 'Details'], array_keys($sheets));
        $this->assertSame(['Stage', 'Entered', 'Succeeded', 'Failed', 'Duration (s)'], $sheets['Stats'][0]);
        $this->assertSame(['MapBaseData', 1, 1, 0, 0.012], $sheets['Stats'][1]);
        $this->assertSame(['ResolveColor', 1, 0, 1, 0.005], $sheets['Stats'][2]);
        $totals = array_filter(
            $sheets['Stats'],
            fn (array $row): bool => isset($row[0]) && in_array($row[0], ['Processed', 'Unrouted', 'Duration (s)'], true),
        );
        $this->assertSame([
            ['Processed', 2],
            ['Unrouted', 1],
        ], array_values(array_filter(
            $totals,
            fn (array $row): bool => $row[0] !== 'Duration (s)',
        )));
    }

    public function test_details_sheet_lists_failures_with_dynamic_context_columns(): void
    {
        $run = new PipelineRun;
        $run->recordFailure([
            'stage' => 'App\\Stages\\ResolveColor',
            'message' => 'Could not resolve color',
            'sku' => 'A-1',
            'context' => ['manufacturer_color' => 'Onyx Mist'],
        ]);
        $run->recordFailure([
            'stage' => 'App\\Stages\\ResolveBrakeType',
            'message' => 'Could not resolve brake type',
            'sku' => 'A-2',
            'context' => ['manufacturer_brake_type' => '', 'brakes' => 'TEKTRO C400'],
        ]);

        (new XlsxReportChannel($this->directory))->send($run, 'acme');

        $sheets = $this->readWorkbook();

        $this->assertSame(
            ['stage', 'sku', 'message', 'manufacturer_color', 'manufacturer_brake_type', 'brakes'],
            $sheets['Details'][0],
        );

        $this->assertSame(
            ['ResolveColor', 'A-1', 'Could not resolve color', 'Onyx Mist', '', ''],
            $sheets['Details'][1],
        );
        $this->assertSame(
            ['ResolveBrakeType', 'A-2', 'Could not resolve brake type', '', '', 'TEKTRO C400'],
            $sheets['Details'][2],
        );
    }

    public function test_details_sheet_has_placeholder_when_no_failures(): void
    {
        (new XlsxReportChannel($this->directory))->send(new PipelineRun, 'acme');

        $sheets = $this->readWorkbook();

        $this->assertSame([['No failure details recorded']], $sheets['Details']);
    }

    public function test_complex_context_values_are_json_encoded(): void
    {
        $run = new PipelineRun;
        $run->recordFailure([
            'stage' => 'App\\Stages\\ValidateRequired',
            'message' => 'Missing required attributes',
            'sku' => 'A-1',
            'context' => ['missing' => ['frame_material', 'brake_type']],
        ]);

        (new XlsxReportChannel($this->directory))->send($run, 'acme');

        $sheets = $this->readWorkbook();

        $this->assertSame('["frame_material","brake_type"]', $sheets['Details'][1][3]);
    }

    /**
     * @return array<string, array<int, array<int, mixed>>>
     */
    private function readWorkbook(): array
    {
        $files = glob($this->directory.'/*.xlsx') ?: [];
        $this->assertNotEmpty($files);

        $reader = new XlsxReader;
        $reader->open($files[0]);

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
