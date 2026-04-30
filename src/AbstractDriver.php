<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer;

use WizcodePl\LunarSupplierNormalizer\Contracts\PipelineResolver;

abstract class AbstractDriver
{
    public function __construct(
        protected readonly PipelineResolver $resolver,
    ) {}

    final public function run(?int $limit = null): PipelineRun
    {
        $run = new PipelineRun;
        $processed = 0;

        foreach ($this->loadStates() as $state) {
            $state->set('_run', $run);

            $pipeline = $this->resolver->resolve($state);
            if ($pipeline !== null) {
                $pipeline->run($state);
            } else {
                $run->unrouted();
            }

            $run->processed();

            $processed++;
            if ($limit !== null && $processed >= $limit) {
                break;
            }
        }

        $run->finish();

        return $run;
    }

    /** @return iterable<int, State> */
    abstract protected function loadStates(): iterable;
}
