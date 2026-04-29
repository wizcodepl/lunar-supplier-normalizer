<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;

/**
 * Concrete pipelines extend this and declare their stages() — the base handles the
 * per-stage try/catch, the early-stop check, the optional error hook, and per-stage
 * timing. Stages są klasami z `public static function run(State $state): void` —
 * czytają z bagu, dopisują do bagu.
 *
 * State jest budowany przez Drivera i wstrzykiwany — pipeline sam nic nie sieje.
 * Concrete pipeline ma do override'u tylko stages() i (opcjonalnie) onStageError().
 *
 * Jeśli Driver wrzucił PipelineRun pod kluczem `_run`, AbstractPipeline tickuje
 * liczniki + akumuluje czas per stage. Bez `_run` w State nadal działa — null-safe.
 */
abstract class AbstractPipeline implements Pipeline
{
    final public function run(State $state): void
    {
        $run = $state->get('_run');

        foreach ($this->stages() as $stage) {
            $run?->entered($stage);
            $start = microtime(true);

            try {
                $stage::run($state);
            } catch (\Throwable $e) {
                $run?->stageDuration($stage, microtime(true) - $start);
                $run?->failed($stage);
                $this->onStageError($stage, $e, $state);

                return;
            }

            $run?->stageDuration($stage, microtime(true) - $start);

            if ($state->isStopped()) {
                $run?->stopped($stage);

                return;
            }

            $run?->exited($stage);
        }
    }

    /**
     * Ordered list of stage class strings to run. Each class must expose
     * `public static function run(State $state): void`.
     *
     * @return array<int, class-string>
     */
    abstract protected function stages(): array;

    /**
     * Called when a stage throws. Default is silent — the pipeline run aborts
     * (return is in run()), the exception is swallowed. Override to log,
     * report, or rethrow.
     */
    protected function onStageError(string $stage, \Throwable $e, State $state): void
    {
        // intentionally empty — override in concrete pipelines to log
    }
}
