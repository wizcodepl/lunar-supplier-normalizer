# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.0.0] - 2026-04-30

### Changed (BREAKING)
- Renamed core class `State` → `Item` (file `src/State.php` → `src/Item.php`)
- Renamed abstract method `AbstractDriver::loadStates()` → `loadItems()`
- All public APIs that took `State $state` now take `Item $item`
- Stage signature: `public static function run(Item $item): void`
- `Item::fail()`, `Item::get()`, `Item::set()`, `Item::has()`, `Item::keys()` unchanged in shape

### Migration
1. Search-replace `WizcodePl\LaravelPipe\State` → `WizcodePl\LaravelPipe\Item`
2. Rename method override `protected function loadStates()` → `loadItems()` in concrete drivers
3. Type-hint replacements `State $state` → `Item $item` (variable name is convention, free to keep `$state`)
4. Constructor calls `new State(...)` → `new Item(...)`

## [1.0.0] - 2026-04-30

### Changed (BREAKING)
- Renamed package from `wizcodepl/lunar-supplier-normalizer` to `wizcodepl/laravel-pipe`
- Renamed root namespace `WizcodePl\LunarSupplierNormalizer\` → `WizcodePl\LaravelPipe\`
- Renamed config file `config/lunar-supplier-normalizer.php` → `config/laravel-pipe.php`
  (config keys now `laravel-pipe.drivers`, `laravel-pipe.reports.*`)
- Renamed service provider `Laravel\NormalizerServiceProvider` → `Laravel\PipeServiceProvider`
- Renamed make command `Laravel\MakeSupplierNormalizerCommand` → `Laravel\MakePipeCommand`
- Artisan commands renamed:
  - `normalizer:sync` → `pipe:sync`
  - `make:supplier-normalizer` → `make:pipe`
- Generator now scaffolds into `app/Pipes/{Name}/` instead of `app/SupplierPipelines/{Name}/`
- Publishable config tag renamed `lunar-supplier-normalizer-config` → `laravel-pipe-config`

### Migration
1. `composer remove wizcodepl/lunar-supplier-normalizer && composer require wizcodepl/laravel-pipe`
2. Search-replace `WizcodePl\LunarSupplierNormalizer` → `WizcodePl\LaravelPipe` across the codebase
3. Rename `config/lunar-supplier-normalizer.php` → `config/laravel-pipe.php` and update keys (`lunar-supplier-normalizer.*` → `laravel-pipe.*`)
4. Replace artisan calls (`normalizer:sync` → `pipe:sync`, `make:supplier-normalizer` → `make:pipe`)
5. Optionally move `app/SupplierPipelines/` → `app/Pipes/` (or keep as-is — only the generator location changed)

## [0.2.0] - 2026-04-30

### Added
- `Contracts\ReportChannel` — interface (`send(PipelineRun $run, string $driverName): void`)
  for pluggable post-sync reporting channels (XLSX file, Slack webhook, mail, etc.)
- `Reports\XlsxReportChannel` — built-in channel, writes a two-sheet Excel
  report (`Stats` + `Details`) to a configurable directory
- `PipelineRun::recordFailure(array $payload)` + `getFailures(): array<int, array>`
  — collects per-record failure payloads during a run
- `AbstractPipeline::buildFailureRecord(string $stage, \Throwable $e, State $state): array`
  — overridable hook to enrich failure records (e.g. inject SKU from baseData)
- `SyncCommand --report=name1,name2` — dispatches the run through registered
  report channels listed in `config('laravel-pipe.reports.channels')`
- New config section `reports.channels` (mapping `<name> => <ReportChannel FQCN>`)
  and `reports.xlsx.directory` (output directory for the built-in channel)

### Dependencies
- Added `openspout/openspout: ^4.0` for the XLSX writer

## [0.1.0] - 2026-04-30

### Added
- `Contracts\Pipeline` — interface (`run(State): void`)
- `Contracts\PipelineResolver` — interface (`resolve(State): ?Pipeline`)
- `State` — mutable per-record bag with `get/set/has/keys` and
  `fail(string $message, array $context = [])`
- `Exceptions\StageFailureException` — thrown by `State::fail()`, carries a
  `public readonly array $context` forwarded to `onStageError`
- `AbstractPipeline` — base class running ordered stages with per-stage
  `try/catch (\Throwable)`, optional `onStageError()` hook, per-stage timing
- `AbstractDriver` — base class iterating `loadStates()`, dispatching through
  the resolver, honouring `?int $limit`; returns `PipelineRun` with stats
- `PipelineRun` — per-stage counters (`entered/succeeded/failed/duration`)
  plus per-run `started_at/finished_at/duration` + `processed/unrouted`
- `Laravel\PipeServiceProvider` — auto-discovered SP, registers the
  artisan commands, publishes the config file
- `Laravel\SyncCommand` — `php artisan pipe:sync {driver} {--limit=}`,
  resolves drivers from `config('laravel-pipe.drivers')`,
  prints per-stage stats table
- `Laravel\MakePipeCommand` —
  `php artisan make:pipe {Name} [--pipeline=Main] [--force]`,
  scaffolds Driver / PipelineResolver / Pipeline files

### Notes
- The core (State, AbstractPipeline, AbstractDriver, PipelineRun,
  StageFailureException) is plain PHP 8.2+. Laravel 11/12 is required only
  for the optional artisan commands and service provider.
- Concrete pipelines, stages, drivers, and supplier clients live in the
  consuming application.
