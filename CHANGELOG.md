# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- `Contracts\Pipeline` — interface (`run(State): void`)
- `State` — mutable per-record bag (`get/set/has/keys` + `stop/isStopped`)
- `AbstractPipeline` — base class running ordered stages with per-stage `try/catch`,
  `state.stop()` short-circuit, optional `onStageError()` hook, per-stage timing
- `AbstractDriver` — base class iterating `loadStates()`, dispatching through
  `pipelineFor()`, honouring `?int $limit`; returns `PipelineRun` with stats
- `PipelineRun` — per-stage counters (`entered/exited/stopped/failed/duration`)
  plus per-run `started_at/finished_at/duration` + `processed`
- `Laravel\NormalizerServiceProvider` — auto-discovered, registers the artisan command
  and publishes the config file
- `Laravel\SyncCommand` — `php artisan normalizer:sync {driver} {--limit=}`, resolves
  drivers from `config('lunar-product-normalizer.drivers')`, prints per-stage stats table

### Notes
- Core (State, AbstractPipeline, AbstractDriver, PipelineRun) is pure PHP 8.2+.
  Laravel 11/12 is required only for the optional artisan command + service provider.
- Concrete pipelines, stages, drivers, and supplier clients live in the consuming app.
