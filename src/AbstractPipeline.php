<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer;

use WizcodePl\LunarSupplierNormalizer\Contracts\Pipeline;
use WizcodePl\LunarSupplierNormalizer\Exceptions\StageFailureException;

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
                $run?->recordFailure($this->buildFailureRecord($stage, $e, $state));
                $this->onStageError($stage, $e, $state);

                return;
            }

            $run?->stageDuration($stage, microtime(true) - $start);
            $run?->succeeded($stage);
        }
    }

    /** @return array<int, class-string> */
    abstract protected function stages(): array;

    protected function onStageError(string $stage, \Throwable $e, State $state): void {}

    /**
     * Build the failure record stored in PipelineRun::recordFailure().
     * Override to inject app-specific identifiers (e.g. SKU from baseData).
     *
     * @return array<string, mixed>
     */
    protected function buildFailureRecord(string $stage, \Throwable $e, State $state): array
    {
        return [
            'stage' => $stage,
            'message' => $e->getMessage(),
            'context' => $e instanceof StageFailureException ? $e->context : [],
        ];
    }
}
