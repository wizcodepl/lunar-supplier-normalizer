<?php

declare(strict_types=1);

use WizcodePl\LaravelPipe\Reports\XlsxReportChannel;

return [
    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    |
    | Map of <name> => <driver FQCN> consumed by the
    | `php artisan pipe:sync {name}` command. Every registered driver must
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
    | Report channels
    |--------------------------------------------------------------------------
    |
    | Map of <name> => <ReportChannel FQCN> invoked by `--report=<name>` (or
    | `--report=name1,name2`). Each class must implement
    | `WizcodePl\LaravelPipe\Contracts\ReportChannel`. They are resolved
    | through the container, so type-hinted constructor dependencies are
    | auto-wired.
    |
    | Built-in channels:
    |   - xlsx → writes a two-sheet (Stats + Details) Excel report into
    |            storage/app/sync-reports/ by default.
    |
    | Add your own (Slack webhook, Mail, SMS, S3 upload, …) by binding
    | a class that implements ReportChannel and listing it here.
    */

    'reports' => [
        'channels' => [
            'xlsx' => XlsxReportChannel::class,
            // 'slack' => App\Reports\SlackReportChannel::class,
            // 'mail'  => App\Reports\MailReportChannel::class,
            // 'sms'   => App\Reports\SmsReportChannel::class,
        ],

        'xlsx' => [
            'directory' => storage_path('app/sync-reports'),
        ],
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
