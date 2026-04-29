<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;

/**
 * Concrete pipelines extend this and declare their stages() — the base handles the
 * per-stage try/catch, the early-stop check, and the optional error hook. Stages
 * are static-method classes with the signature `public static function run(State $state): void`;
 * they read their inputs from the State bag and write outputs back.
 */
abstract class AbstractPipeline implements Pipeline
{
    final public function run(array $rawData): void
    {
        $state = $this->initialState($rawData);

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
     * Build the initial State for a run. Default seeds 'rawData' only; override
     * to inject pipeline-instance dependencies (e.g. ProductType) into the bag
     * so stages can pick them up by key.
     */
    protected function initialState(array $rawData): State
    {
        return new State(['rawData' => $rawData]);
    }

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
