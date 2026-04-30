<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer;

use WizcodePl\LunarSupplierNormalizer\Contracts\Pipeline;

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
            $run?->succeeded($stage);
        }
    }

    /** @return array<int, class-string> */
    abstract protected function stages(): array;

    protected function onStageError(string $stage, \Throwable $e, State $state): void {}
}
