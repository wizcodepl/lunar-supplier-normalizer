# lunar-product-normalizer

Pipeline contracts for normalizing supplier product feeds into Lunar.

This package ships only the contracts (`Pipeline`, `PipelineRouter`) — the
shape supplier sync code in your app implements. Concrete pipelines, stages,
and stage libraries live in the consuming application.

## Install

```bash
composer require wizcodepl/lunar-product-normalizer
```

## Contracts

```php
namespace WizcodePl\LunarProductNormalizer\Contracts;

interface Pipeline
{
    public function run(array $rawData): void;
}

interface PipelineRouter
{
    public function route(array $rawData): ?Pipeline;
}
```

## Usage shape

```php
use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;
use WizcodePl\LunarProductNormalizer\Contracts\PipelineRouter;

class AcmePipelineRouter implements PipelineRouter
{
    public function route(array $rawData): ?Pipeline
    {
        return match (true) {
            $this->isBike($rawData) => new BikesPipeline($this->resolveType($rawData)),
            $this->isEbike($rawData) => new EbikesPipeline($this->resolveType($rawData)),
            default => null,
        };
    }
}

class BikesPipeline implements Pipeline
{
    public function run(array $rawData): void
    {
        // map → normalize → validate → persist
    }
}
```

The orchestrating Synchronizer fetches records from the supplier and dispatches:

```php
foreach ($client->fetchAll() as $record) {
    $pipeline = $router->route($record);
    $pipeline?->run($record);
}
```

## License

MIT
