<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    |
    | Mapa <name> => <FQN klasy Drivera> wykorzystywana przez komendę
    | `php artisan normalizer:sync {name}`. Każdy zarejestrowany driver musi
    | rozszerzać `WizcodePl\LunarProductNormalizer\AbstractDriver` i być
    | rozwiązywalny przez kontener (auto-wiring działa, jeśli ma typowane
    | dependencies — np. Client, PipelineRouter).
    |
    | Przykład:
    |
    |   'drivers' => [
    |       'polsport' => App\SupplierPipelines\Polsport\PolsportDriver::class,
    |       'acme'     => App\SupplierPipelines\Acme\AcmeDriver::class,
    |   ],
    */

    'drivers' => [
        //
    ],
];
