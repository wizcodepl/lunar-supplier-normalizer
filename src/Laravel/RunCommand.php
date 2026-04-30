<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Laravel;

use Illuminate\Console\Command;
use WizcodePl\LaravelPipe\AbstractDriver;
use WizcodePl\LaravelPipe\PipelineRun;

class RunCommand extends Command
{
    protected $signature = 'pipe:run
                            {driver : Driver name from config(laravel-pipe.drivers)}
                            {--limit= : Max records to process}';

    protected $description = 'Run a registered driver pipeline and print per-stage stats';

    public function handle(): int
    {
        $name = $this->argument('driver');
        if (! is_string($name) || $name === '') {
            $this->error('Driver name must be a non-empty string.');

            return self::FAILURE;
        }

        $drivers = (array) config('laravel-pipe.drivers', []);

        if (! isset($drivers[$name])) {
            $this->error("Driver [{$name}] is not registered in config(laravel-pipe.drivers).");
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
            $this->error("Run failed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->printSummary($run);

        return self::SUCCESS;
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
}
