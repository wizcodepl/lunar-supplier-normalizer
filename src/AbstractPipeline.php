<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;

/**
 * Concrete pipelines extend this and declare their stages() — the base handles the
 * per-stage try/catch, the early-stop check, and the optional error hook. Stages
 * are static-method classes with the signature `public static function run(State $state): void`;
 * they read their inputs from the State bag and write outputs back.
 *
 * State is built upstream (Synchronizer/Router) and handed to run() — the pipeline
 * itself doesn't seed it, so concrete pipelines have nothing to override beyond
 * stages() and (optionally) onStageError().
 */
abstract class AbstractPipeline implements Pipeline
{
    final public function run(State $state): void
    {
        foreach ($this->stages() as $stage) {
            try {
                $stage::run($state);
            } catch (\Throwable $e) {
                $this->onStageError($stage, $e, $state);

                return;
            }

            if ($state->isStopped()) {
                return;
            }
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
