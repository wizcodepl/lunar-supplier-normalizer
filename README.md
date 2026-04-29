# lunar-product-normalizer

Pipeline contracts and driver framework for normalizing supplier product feeds into Lunar.

The package ships only the framework — contracts, base classes, run statistics, discovery
helper. Concrete drivers, pipelines, stages, and supplier clients live in the consuming
application.

Zero Laravel coupling, zero Lunar coupling, pure PHP 8.2+.

## Install

```bash
composer require wizcodepl/lunar-product-normalizer
```

## What's in the box

```
WizcodePl\LunarProductNormalizer\
├── Contracts\Pipeline                interface — run(State $state): void
├── Contracts\PipelineRouter          interface — route(State $state): ?Pipeline
├── State                             mutable bag passed between stages
├── AbstractPipeline                  base class running stages with try/catch + stop check
├── AbstractDriver                    base class loading records and dispatching
├── PipelineRun                       per-run + per-stage counters and timing
└── PipelineDiscovery                 convention-based *Pipeline class scanner
```

## Concept

```
Driver         iterates State'y from supplier source
   │           (HTTP API, file, queue — whatever loadStates() yields)
   ▼
PipelineRouter decides which Pipeline class handles each State
   │           (per-record routing — match on rawData content)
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
use WizcodePl\LunarProductNormalizer\Contracts\PipelineRouter;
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

// Router — picks the Pipeline per record
class MyRouter implements PipelineRouter
{
    public function route(State $state): ?Pipeline
    {
        return new BikesPipeline();
    }
}

// Driver — knows where records come from
class MyDriver extends AbstractDriver
{
    protected function loadStates(): iterable
    {
        foreach ($this->fetchFromApi() as $record) {
            yield new State(['rawData' => $record]);
        }
    }
}

// Run
$driver = new MyDriver(new MyRouter());
$run = $driver->run(limit: 10);

echo "Processed: {$run->getProcessed()}\n";
echo "Duration: " . round($run->duration(), 2) . "s\n";
foreach ($run->getStages() as $stage => $stats) {
    printf("%s: %d entered, %d exited, %d failed\n", $stage,
        $stats['entered'], $stats['exited'], $stats['failed']);
}
```

## Contracts

### `Pipeline`

```php
interface Pipeline
{
    public function run(State $state): void;
}
```

Most users extend `AbstractPipeline` instead of implementing the interface directly.

### `PipelineRouter`

```php
interface PipelineRouter
{
    public function route(State $state): ?Pipeline;
}
```

Returning `null` skips the record (Driver still counts it as processed). Returning a
`Pipeline` instance hands the record over.

## State

Mutable bag, used per-record:

```php
$state = new State(['rawData' => $apiRecord]);
$state->get('rawData');                           // read
$state->set('baseData', [...]);                   // write
$state->has('product');                           // boolean (true even if value is null)
$state->stop();                                   // graceful short-circuit (no exception)
$state->isStopped();                              // checked between stages
$state->keys();                                   // ['rawData', 'baseData', …]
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
1. Increment `entered` counter
2. `try { Stage::run($state) } catch (\Throwable $e) { onStageError(); return; }`
3. Record duration
4. If `$state->isStopped()` → increment `stopped`, return
5. Increment `exited`, continue to next stage

## AbstractDriver

Drivers know **how** to load records. Override `loadStates()` to yield `State` instances:

```php
class MyDriver extends AbstractDriver
{
    public function __construct(
        private MyClient $client,
        PipelineRouter $router,
    ) {
        parent::__construct($router);
    }

    protected function loadStates(): iterable
    {
        foreach ($this->client->stream() as $record) {
            yield new State(['rawData' => $record]);
        }
    }
}
```

`run(?int $limit = null): PipelineRun` walks `loadStates()`, dispatches each State through
the router, breaks when limit reached. Generator + early break = lazy fetching.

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

Reading the counters: `entered - exited - stopped - failed` should be 0 per stage at the
end. A high `failed` for a specific stage tells you exactly where things break.

## PipelineDiscovery

Convention-based scanner: finds every concrete class under a root namespace whose short
name ends with `Pipeline` and that implements the contract.

```php
use WizcodePl\LunarProductNormalizer\PipelineDiscovery;

$pipelines = PipelineDiscovery::discover(
    directory: app_path('SupplierPipelines/Polsport'),
    rootNamespace: 'App\\SupplierPipelines\\Polsport',
);
// → ['App\SupplierPipelines\Polsport\BikesPipeline\BikesPipeline', …]
```

Useful for admin UIs listing available pipelines, validation, or smoke tests checking that
your pipelines all wire up.

## License

MIT
