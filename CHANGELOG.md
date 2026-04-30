# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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
- `Laravel\NormalizerServiceProvider` — auto-discovered SP, registers the
  artisan commands, publishes the config file
- `Laravel\SyncCommand` — `php artisan normalizer:sync {driver} {--limit=}`,
  resolves drivers from `config('lunar-supplier-normalizer.drivers')`,
  prints per-stage stats table
- `Laravel\MakeSupplierNormalizerCommand` —
  `php artisan make:supplier-normalizer {Name} [--pipeline=Main] [--force]`,
  scaffolds Driver / PipelineResolver / Pipeline files

### Notes
- The core (State, AbstractPipeline, AbstractDriver, PipelineRun,
  StageFailureException) is plain PHP 8.2+. Laravel 11/12 is required only
  for the optional artisan commands and service provider.
- Concrete pipelines, stages, drivers, and supplier clients live in the
  consuming application.
