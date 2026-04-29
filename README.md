# lunar-product-normalizer

Pipeline contracts for normalizing supplier product feeds into Lunar.

This package ships the `Pipeline` and `PipelineRouter` contracts plus a
`PipelineDiscovery` helper. Concrete pipelines, stages, and the stage
library itself live in the consuming application.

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

## Naming convention

Pipeline classes must end with the `Pipeline` suffix:

```
BikesPipeline.php          // class BikesPipeline implements Pipeline
EbikesPipeline.php         // class EbikesPipeline implements Pipeline
```

That's how `PipelineDiscovery` finds them. Stages, value objects, helpers
that don't end with `Pipeline` are invisible to discovery — keep them in
sub-namespaces (e.g. `BikesPipeline/Stages/...`).

## Discovery

```php
use WizcodePl\LunarProductNormalizer\PipelineDiscovery;

$pipelines = PipelineDiscovery::discover(
    directory: app_path('SupplierPipelines/Polsport'),
    rootNamespace: 'App\\SupplierPipelines\\Polsport',
);

// → ['App\SupplierPipelines\Polsport\BikesPipeline',
//    'App\SupplierPipelines\Polsport\EbikesPipeline']
```

It walks the directory recursively, picks files ending with `Pipeline.php`,
loads the class, and keeps only non-abstract implementations of the
`Pipeline` contract.

## Usage shape

```php
use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;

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
    $pipeline = $resolveFor($record); // your supply config / router
    $pipeline?->run($record);
}
```

## License

MIT
