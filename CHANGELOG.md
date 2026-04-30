# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.0] - 2026-04-30

### Changed (breaking)
- Renamed `Laravel\SyncCommand` → `Laravel\RunCommand`. Artisan signature
  `pipe:sync {driver}` → `pipe:run {driver}`. Update CI / cron / docs accordingly.

### Removed
- `Contracts\ReportChannel` interface, `Reports\XlsxReportChannel`, and the
  `--report` flag on the run command. The console summary (per-stage table +
  Processed/Unrouted/Duration) plus `PipelineRun::getFailures()` cover the
  primary reporting needs; consumers that want richer outputs can build
  them on top of the run object.
- `openspout/openspout` runtime dependency.
- `reports` config block in `config/laravel-pipe.php`.

## [0.1.0] - 2026-04-30

Initial public release.

### Added
- `Contracts\Pipeline` — interface (`run(Item $item): void`)
- `Contracts\PipelineResolver` — interface (`resolve(Item $item): ?Pipeline`)
- `Contracts\ReportChannel` — interface (`send(PipelineRun $run, string $driverName): void`)
- `Item` — mutable per-record bag with `get / set / has / keys` and
  `fail(string $message, array $context = []): never`
- `Exceptions\StageFailureException` — thrown by `Item::fail()`, carries a
  `public readonly array $context` forwarded to `onStageError`
- `AbstractPipeline` — base class running ordered stages with per-stage
  `try/catch (\Throwable)`, optional `onStageError()` hook, overridable
  `buildFailureRecord()` for app-specific identifiers (e.g. SKU), per-stage timing
- `AbstractDriver` — base class iterating `loadItems()`, dispatching through
  the resolver, honouring `?int $limit`; returns `PipelineRun` with stats
- `PipelineRun` — per-stage counters (`entered / succeeded / failed / duration`)
  plus per-run `started_at / finished_at / duration` + `processed / unrouted`,
  failure collection (`recordFailure / getFailures`)
- `Reports\XlsxReportChannel` — built-in channel that writes a two-sheet Excel
  workbook (`Stats` + `Details`) to a configurable directory
- `Laravel\PipeServiceProvider` — auto-discovered SP, registers artisan commands,
  publishes the config file
- `Laravel\SyncCommand` — `php artisan pipe:sync {driver} [--limit=N]
  [--report=name1,name2]`, resolves drivers from
  `config('laravel-pipe.drivers')`, prints per-stage stats table, dispatches
  registered report channels
- `Laravel\MakePipeCommand` — `php artisan make:pipe {Name}
  [--pipeline=Main] [--force]` scaffolds Driver / PipelineResolver / Pipeline
  files; output path + namespace driven by `laravel-pipe.make.{path,namespace}`
  config keys

### Notes
- Core (`Item`, `AbstractPipeline`, `AbstractDriver`, `PipelineRun`,
  `StageFailureException`) is plain PHP 8.2+. Laravel 11/12 is required only
  for the optional artisan commands and service provider.
- Concrete pipelines, stages, drivers, and supplier clients live in the
  consuming application — the package supplies the orchestration framework.
