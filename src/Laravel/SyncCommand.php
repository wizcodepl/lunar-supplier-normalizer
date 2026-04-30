<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Laravel;

use Illuminate\Console\Command;
use WizcodePl\LunarSupplierNormalizer\AbstractDriver;
use WizcodePl\LunarSupplierNormalizer\Contracts\ReportChannel;
use WizcodePl\LunarSupplierNormalizer\PipelineRun;

class SyncCommand extends Command
{
    protected $signature = 'normalizer:sync
                            {driver : Driver name from config(lunar-supplier-normalizer.drivers)}
                            {--limit= : Max records to process}
                            {--report= : Comma-separated channel names from config(lunar-supplier-normalizer.reports.channels), e.g. --report=xlsx,slack}';

    protected $description = 'Run a registered supplier driver and print per-stage stats';

    public function handle(): int
    {
        $name = $this->argument('driver');
        if (! is_string($name) || $name === '') {
            $this->error('Driver name must be a non-empty string.');

            return self::FAILURE;
        }

        $drivers = (array) config('lunar-supplier-normalizer.drivers', []);

        if (! isset($drivers[$name])) {
            $this->error("Driver [{$name}] is not registered in config(lunar-supplier-normalizer.drivers).");
            $this->line('Available: '.($drivers === [] ? '<none>' : implode(', ', array_keys($drivers))));

            return self::FAILURE;
        }

        $class = $drivers[$name];

        if (! is_string($class) || ! class_exists($class)) {
            $this->error("Driver [{$name}] points to non-existent class [{$class}].");

            return self::FAILURE;
        }

        $driver = $this->laravel->make($class);

        if (! $driver instanceof AbstractDriver) {
            $this->error("Driver [{$name}] ({$class}) must extend ".AbstractDriver::class.'.');

            return self::FAILURE;
        }

        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        $this->info("Running driver [{$name}]".($limit !== null ? " (limit={$limit})" : '').'...');

        try {
            $run = $driver->run(limit: $limit);
        } catch (\Throwable $e) {
            $this->error("Sync failed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->printSummary($run);

        return $this->dispatchReports($run, $name);
    }

    private function printSummary(PipelineRun $run): void
    {
        $this->newLine();
        $this->info(sprintf(
            'Processed: %d  •  Unrouted: %d  •  Duration: %.2fs',
            $run->getProcessed(),
            $run->getUnrouted(),
            $run->duration(),
        ));
        $this->newLine();

        $rows = [];
        foreach ($run->getStages() as $stage => $stats) {
            $rows[] = [
                $stage,
                $stats['entered'],
                $stats['succeeded'],
                $stats['failed'],
                sprintf('%.3fs', $stats['duration']),
            ];
        }

        if ($rows !== []) {
            $this->table(['Stage', 'Entered', 'Succeeded', 'Failed', 'Duration'], $rows);
        }
    }

    private function dispatchReports(PipelineRun $run, string $driverName): int
    {
        $option = $this->option('report');
        if (! is_string($option) || $option === '') {
            return self::SUCCESS;
        }

        $registered = (array) config('lunar-supplier-normalizer.reports.channels', []);
        $names = array_filter(array_map('trim', explode(',', $option)));

        $exitCode = self::SUCCESS;

        foreach ($names as $channelName) {
            if (! isset($registered[$channelName])) {
                $this->warn(sprintf(
                    'Report channel [%s] is not registered. Available: %s',
                    $channelName,
                    $registered === [] ? '<none>' : implode(', ', array_keys($registered)),
                ));
                $exitCode = self::FAILURE;

                continue;
            }

            $channelClass = $registered[$channelName];

            try {
                $channel = $this->laravel->make($channelClass);
            } catch (\Throwable $e) {
                $this->error("Could not resolve report channel [{$channelName}] ({$channelClass}): {$e->getMessage()}");
                $exitCode = self::FAILURE;

                continue;
            }

            if (! $channel instanceof ReportChannel) {
                $this->error(sprintf(
                    'Report channel [%s] (%s) must implement %s.',
                    $channelName,
                    $channelClass,
                    ReportChannel::class,
                ));
                $exitCode = self::FAILURE;

                continue;
            }

            try {
                $channel->send($run, $driverName);
                $this->info("Report sent via [{$channelName}].");
            } catch (\Throwable $e) {
                $this->error("Report channel [{$channelName}] failed: {$e->getMessage()}");
                $exitCode = self::FAILURE;
            }
        }

        return $exitCode;
    }
}
