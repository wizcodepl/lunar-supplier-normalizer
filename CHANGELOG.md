# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- `Contracts\Pipeline` — interface (`run(State): void`)
- `Contracts\PipelineRouter` — interface (`route(State): ?Pipeline`)
- `State` — mutable per-record bag (`get/set/has/keys` + `stop/isStopped`)
- `AbstractPipeline` — base class running ordered stages with per-stage `try/catch`,
  `state.stop()` short-circuit, optional `onStageError()` hook
- `AbstractDriver` — base class iterating `loadStates()`, dispatching through router,
  honouring `?int $limit`; returns `PipelineRun` with stats
- `PipelineRun` — per-stage counters (`entered/exited/stopped/failed/duration`)
  plus per-run `started_at/finished_at/duration` + `processed`
- `PipelineDiscovery::discover()` — convention-based scanner finding `*Pipeline.php`
  classes that implement the contract under a given root directory + namespace

### Notes
- Package itself depends only on PHP 8.2+. No Laravel, no Lunar coupling.
- All concrete pipelines, stages, and drivers live in the consuming application.
