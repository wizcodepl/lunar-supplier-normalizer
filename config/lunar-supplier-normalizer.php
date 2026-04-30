<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    |
    | Map of <name> => <driver FQCN> consumed by the
    | `php artisan normalizer:sync {name}` command. Every registered driver
    | must extend `WizcodePl\LunarSupplierNormalizer\AbstractDriver` and be
    | resolvable through the container (auto-wiring works as long as the
    | constructor uses typed dependencies — e.g. an API Client and a
    | PipelineResolver).
    |
    | Example:
    |
    |   'drivers' => [
    |       'acme'    => App\SupplierPipelines\Acme\AcmeDriver::class,
    |       'globex'  => App\SupplierPipelines\Globex\GlobexDriver::class,
    |   ],
    */

    'drivers' => [
        //
    ],
];
