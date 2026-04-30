<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Laravel;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class MakeSupplierNormalizerCommand extends Command
{
    protected $signature = 'make:supplier-normalizer
                            {name : Supplier name in StudlyCase (e.g. Acme, EcoBike)}
                            {--pipeline=Main : Default pipeline name (StudlyCase)}
                            {--force : Overwrite existing files}';

    protected $description = 'Scaffold a new supplier normalizer (Driver + Resolver + Pipeline + Stages skeleton)';

    public function handle(Filesystem $files): int
    {
        $rawName = $this->argument('name');
        $rawPipeline = $this->option('pipeline');
        if (! is_string($rawName) || ! is_string($rawPipeline)) {
            $this->error('Arguments must be strings.');

            return self::FAILURE;
        }

        $name = Str::studly($rawName);
        $pipelineName = Str::studly($rawPipeline).'Pipeline';
        $force = (bool) $this->option('force');

        $base = app_path("SupplierPipelines/{$name}");

        $targets = [
            "{$base}/{$name}Driver.php" => $this->driverStub($name),
            "{$base}/{$name}PipelineResolver.php" => $this->resolverStub($name, $pipelineName),
            "{$base}/{$pipelineName}/{$pipelineName}.php" => $this->pipelineStub($name, $pipelineName),
        ];

        foreach ($targets as $path => $contents) {
            if ($files->exists($path) && ! $force) {
                $this->warn("Skipped (exists): {$path}");

                continue;
            }

            $files->ensureDirectoryExists(dirname($path));
            $files->put($path, $contents);
            $this->info("Created: {$path}");
        }

        $this->newLine();
        $this->line('Next steps:');
        $this->line("  1. Implement <info>{$name}Driver::loadStates()</info> — fetch records, yield State per record.");
        $this->line("  2. Implement <info>{$name}PipelineResolver::resolve()</info> — map record → Pipeline class.");
        $this->line("  3. Add stages under <info>{$pipelineName}/Stages/</info> and list them in <info>{$pipelineName}::stages()</info>.");
        $this->line('  4. Register driver in <info>config/lunar-supplier-normalizer.php</info>:');
        $this->line("       'drivers' => [");
        $this->line("           '".Str::kebab($name)."' => App\\SupplierPipelines\\{$name}\\{$name}Driver::class,");
        $this->line('       ],');
        $this->line('  5. Run: <info>php artisan normalizer:sync '.Str::kebab($name).'</info>');

        return self::SUCCESS;
    }

    private function driverStub(string $name): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\\SupplierPipelines\\{$name};

        use WizcodePl\\LunarSupplierNormalizer\\AbstractDriver;
        use WizcodePl\\LunarSupplierNormalizer\\State;

        class {$name}Driver extends AbstractDriver
        {
            public function __construct(
                {$name}PipelineResolver \$resolver,
            ) {
                parent::__construct(\$resolver);
            }

            protected function loadStates(): iterable
            {
                // TODO: fetch records from the supplier (HTTP API, file, queue, anything)
                //       and yield a State per record. Remember to dedupe by record id.
                //
                // Example:
                //   foreach (\$this->client->fetchAll() as \$record) {
                //       yield new State(['rawData' => \$record]);
                //   }

                return [];
            }
        }

        PHP;
    }

    private function resolverStub(string $name, string $pipelineName): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\\SupplierPipelines\\{$name};

        use App\\SupplierPipelines\\{$name}\\{$pipelineName}\\{$pipelineName};
        use WizcodePl\\LunarSupplierNormalizer\\Contracts\\Pipeline;
        use WizcodePl\\LunarSupplierNormalizer\\Contracts\\PipelineResolver as PipelineResolverContract;
        use WizcodePl\\LunarSupplierNormalizer\\State;

        class {$name}PipelineResolver implements PipelineResolverContract
        {
            public function resolve(State \$state): ?Pipeline
            {
                // TODO: inspect \$state->get('rawData') and pick a pipeline.
                //       Return null to skip the record (counted as 'unrouted').
                //
                // Example:
                //   if (\$this->matchesSomeCondition(\$state)) {
                //       return new {$pipelineName}();
                //   }
                //   return null;

                return new {$pipelineName};
            }
        }

        PHP;
    }

    private function pipelineStub(string $name, string $pipelineName): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\\SupplierPipelines\\{$name}\\{$pipelineName};

        use Illuminate\\Support\\Facades\\Log;
        use WizcodePl\\LunarSupplierNormalizer\\AbstractPipeline;
        use WizcodePl\\LunarSupplierNormalizer\\State;

        class {$pipelineName} extends AbstractPipeline
        {
            protected function stages(): array
            {
                // TODO: add stage classes from Stages/ — run sequentially on the State.
                //       Each stage has `public static function run(State \$state): void`.
                return [
                    // Stages\\MapBaseData::class,
                    // Stages\\NormalizeAttributes::class,
                    // Stages\\PersistProduct::class,
                ];
            }

            protected function onStageError(string \$stage, \\Throwable \$e, State \$state): void
            {
                Log::channel('sync_quality')->error('".strtolower($name)." | stage failed', [
                    'stage' => \$stage,
                    'message' => \$e->getMessage(),
                ]);
            }
        }

        PHP;
    }
}
