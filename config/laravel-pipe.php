<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    |
    | Map of <name> => <driver FQCN> consumed by the
    | `php artisan pipe:run {name}` command. Every registered driver must
    | extend `WizcodePl\LaravelPipe\AbstractDriver` and be resolvable through
    | the container (auto-wiring works as long as the constructor uses typed
    | dependencies — e.g. an API Client and a PipelineResolver).
    */

    'drivers' => [
        // 'acme'   => App\Pipes\Acme\AcmeDriver::class,
        // 'globex' => App\Pipes\Globex\GlobexDriver::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | make:pipe scaffolding
    |--------------------------------------------------------------------------
    |
    | Where `php artisan make:pipe {Name}` writes the generated Driver /
    | Resolver / Pipeline files. `path` is relative to app_path() and
    | `namespace` is the matching root namespace. The package does not assume
    | a directory layout — set whatever your project uses (e.g. 'Pipes',
    | 'SupplierPipelines', 'Etl', 'Imports').
    */

    'make' => [
        'path' => 'Pipes',
        'namespace' => 'App\\Pipes',
    ],
];
