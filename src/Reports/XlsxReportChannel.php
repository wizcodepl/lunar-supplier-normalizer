<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Reports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use WizcodePl\LunarSupplierNormalizer\Contracts\ReportChannel;
use WizcodePl\LunarSupplierNormalizer\PipelineRun;

class XlsxReportChannel implements ReportChannel
{
    public function __construct(
        private readonly string $directory,
    ) {}

    public function send(PipelineRun $run, string $driverName): void
    {
        if (! is_dir($this->directory) && ! @mkdir($this->directory, 0775, true) && ! is_dir($this->directory)) {
            throw new \RuntimeException("Could not create directory [{$this->directory}] for the XLSX report.");
        }

        $path = rtrim($this->directory, '/').'/'.$driverName.'-'.date('Y-m-d_His').'.xlsx';

        $writer = new XlsxWriter;
        $writer->openToFile($path);

        $this->writeStatsSheet($writer, $run);
        $this->writeDetailsSheet($writer, $run);

        $writer->close();
    }

    private function writeStatsSheet(XlsxWriter $writer, PipelineRun $run): void
    {
        $writer->getCurrentSheet()->setName('Stats');

        $writer->addRow(Row::fromValues(['Stage', 'Entered', 'Succeeded', 'Failed', 'Duration (s)']));

        foreach ($run->getStages() as $stage => $stats) {
            $writer->addRow(Row::fromValues([
                self::shortStageName($stage),
                $stats['entered'],
                $stats['succeeded'],
                $stats['failed'],
                round($stats['duration'], 3),
            ]));
        }

        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['Processed', $run->getProcessed()]));
        $writer->addRow(Row::fromValues(['Unrouted', $run->getUnrouted()]));
        $writer->addRow(Row::fromValues(['Duration (s)', round($run->duration(), 2)]));
    }

    private function writeDetailsSheet(XlsxWriter $writer, PipelineRun $run): void
    {
        $writer->addNewSheetAndMakeItCurrent()->setName('Details');

        $failures = $run->getFailures();
        if ($failures === []) {
            $writer->addRow(Row::fromValues(['No failure details recorded']));

            return;
        }

        $columns = self::columnsFor($failures);
        $writer->addRow(Row::fromValues(array_values($columns)));

        foreach ($failures as $failure) {
            $writer->addRow(Row::fromValues(array_values(array_map(
                fn (string $column) => self::stringify(self::resolveValue($failure, $column)),
                $columns,
            ))));
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $failures
     * @return array<int, string>
     */
    private static function columnsFor(array $failures): array
    {
        $context = [];
        foreach ($failures as $failure) {
            $ctx = $failure['context'] ?? [];
            if (is_array($ctx)) {
                foreach (array_keys($ctx) as $key) {
                    $context[(string) $key] = true;
                }
            }
        }

        return ['stage', 'sku', 'message', ...array_keys($context)];
    }

    /**
     * @param  array<string, mixed>  $failure
     */
    private static function resolveValue(array $failure, string $column): mixed
    {
        if (in_array($column, ['stage', 'sku', 'message'], true)) {
            $value = $failure[$column] ?? null;

            return $column === 'stage' && is_string($value) ? self::shortStageName($value) : $value;
        }

        $context = $failure['context'] ?? [];

        return is_array($context) ? ($context[$column] ?? null) : null;
    }

    private static function shortStageName(string $fqcn): string
    {
        $pos = strrpos($fqcn, '\\');

        return $pos === false ? $fqcn : substr($fqcn, $pos + 1);
    }

    private static function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
