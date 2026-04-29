# lunar-product-normalizer

Pipeline contracts and driver framework for normalizing supplier product feeds into Lunar.

The package ships only the framework — a `Pipeline` contract, base classes for concrete
drivers and pipelines, run statistics, and a Laravel artisan command. Concrete drivers,
pipelines, stages, and supplier clients live in the consuming application.

Pure PHP 8.2+ at the core; Laravel 11/12 only for the optional artisan command + service
provider.

## Install

```bash
composer require wizcodepl/lunar-product-normalizer
```

## What's in the box

```
WizcodePl\LunarProductNormalizer\
├── Contracts\Pipeline                interface — run(State $state): void
├── State                             mutable bag passed between stages
├── AbstractPipeline                  base — runs stages with try/catch + stop check
├── AbstractDriver                    base — loads records, dispatches via pipelineFor()
├── PipelineRun                       per-run + per-stage counters and timing
└── Laravel\
    ├── NormalizerServiceProvider     auto-discovered Laravel SP
    └── SyncCommand                   `php artisan normalizer:sync {driver}`
```

## Concept

```
Driver         iterates State'y from supplier source
   │           (loadStates() yields a State per record — HTTP API, file, queue, anything)
   ▼
Driver         decides which Pipeline class handles each State
   │           (pipelineFor() — write any logic; null = skip)
   ▼
Pipeline       runs ordered Stages over the State
   │           (each Stage reads inputs from State, writes outputs back)
   ▼
PipelineRun    accumulates stats: per-stage entered/exited/stopped/failed/duration
```

## Example

```php
use WizcodePl\LunarProductNormalizer\AbstractDriver;
use WizcodePl\LunarProductNormalizer\AbstractPipeline;
use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;
use WizcodePl\LunarProductNormalizer\State;

// Stage — pure function over State
class MapBaseData
{
    public static function run(State $state): void
    {
        $raw = $state->get('rawData');
        $state->set('baseData', ['sku' => $raw['Sku'], 'price' => $raw['Price']]);
    }
}

// Pipeline — declares the ordered list of Stages
class BikesPipeline extends AbstractPipeline
{
    protected function stages(): array
    {
        return [MapBaseData::class /* , … */];
    }
}

// Driver — knows where records come from AND which pipeline gets each one
class MyDriver extends AbstractDriver
{
    public function __construct(private MyClient $client) {}

    protected function loadStates(): iterable
    {
        foreach ($this->client->fetchAll() as $record) {
            yield new State(['rawData' => $record]);
        }
    }

    protected function pipelineFor(State $state): ?Pipeline
    {
        return new BikesPipeline();
    }
}

// Run
$driver = new MyDriver($client);
$run = $driver->run(limit: 10);

echo "Processed: {$run->getProcessed()}\n";
echo "Duration: " . round($run->duration(), 2) . "s\n";
foreach ($run->getStages() as $stage => $stats) {
    printf("%s: %d entered, %d exited, %d failed\n", $stage,
        $stats['entered'], $stats['exited'], $stats['failed']);
}
```

## State

Mutable bag, used per-record:

```php
$state = new State(['rawData' => $apiRecord]);
$state->get('rawData');                           // read (with optional default)
$state->set('baseData', [...]);                   // write
$state->has('product');                           // boolean (true even if value is null)
$state->stop();                                   // graceful short-circuit (no exception)
$state->isStopped();                              // checked between stages
```

The Driver injects a `PipelineRun` instance under the reserved key `_run`. Don't write to
that key in stages — the framework owns it.

## AbstractPipeline

Concrete pipelines extend this and only declare `stages()`. Optionally override
`onStageError()` for logging:

```php
class BikesPipeline extends AbstractPipeline
{
    protected function stages(): array
    {
        return [
            MapBaseData::class,
            NormalizeAttributes::class,
            // ...
        ];
    }

    protected function onStageError(string $stage, \Throwable $e, State $state): void
    {
        // log it, send to Sentry, whatever — the chain is already aborted at this point
    }
}
```

Per-stage flow inside `run()`:

1. Increment `entered` counter on the active `PipelineRun`
2. `try { Stage::run($state) } catch (\Throwable $e) { onStageError(); return; }`
3. Record duration
4. If `$state->isStopped()` → increment `stopped`, return
5. Increment `exited`, continue to next stage

## AbstractDriver

Drivers know **how** to load records and **which** pipeline gets each one. Override
`loadStates()` to yield `State` instances and `pipelineFor()` to pick the pipeline:

```php
class MyDriver extends AbstractDriver
{
    public function __construct(private MyClient $client) {}

    protected function loadStates(): iterable
    {
        foreach ($this->client->stream() as $record) {
            yield new State(['rawData' => $record]);
        }
    }

    protected function pipelineFor(State $state): ?Pipeline
    {
        // Look at $state->get('rawData') and pick — any logic.
        return new BikesPipeline();
    }
}
```

`run(?int $limit = null): PipelineRun` walks `loadStates()`, calls `pipelineFor()` per
state, breaks when limit reached. Generator + early break = lazy fetching.

## PipelineRun

Returned by `Driver::run()`. Aggregated stats useful for logging, admin UI, or alerts:

```php
$run = $driver->run();

$run->getProcessed();                             // int — records driver iterated
$run->getStartedAt();                             // \DateTimeImmutable
$run->getFinishedAt();                            // ?\DateTimeImmutable (null until finish())
$run->duration();                                 // float seconds (works during run too)
$run->statsFor(MapBaseData::class);
// ['entered' => 100, 'exited' => 95, 'stopped' => 0, 'failed' => 5, 'duration' => 2.34]
$run->getStages();                                // all stages, insertion order
$run->toArray();                                  // serializable for DB / JSON / log
```

`entered - exited - stopped - failed` should be 0 per stage at the end. A high `failed`
on a specific stage tells you exactly where things break.

## Laravel — `php artisan normalizer:sync {driver}`

The package ships an auto-discovered service provider with one artisan command. Register
your drivers in the published config:

```bash
php artisan vendor:publish --tag=lunar-product-normalizer-config
```

```php
// config/lunar-product-normalizer.php
return [
    'drivers' => [
        'polsport' => App\SupplierPipelines\Polsport\PolsportDriver::class,
        'acme'     => App\SupplierPipelines\Acme\AcmeDriver::class,
    ],
];
```

Then:

```bash
php artisan normalizer:sync polsport
php artisan normalizer:sync polsport --limit=10
```

The command resolves the driver through the container (so its constructor dependencies
auto-wire), calls `run()`, and prints a per-stage stats table at the end.

## License

MIT
