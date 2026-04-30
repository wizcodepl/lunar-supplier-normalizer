<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe;

use WizcodePl\LaravelPipe\Contracts\PipelineResolver;

abstract class AbstractDriver
{
    public function __construct(
        protected readonly PipelineResolver $resolver,
    ) {}

    final public function run(?int $limit = null): PipelineRun
    {
        $run = new PipelineRun;
        $processed = 0;

        foreach ($this->loadItems() as $item) {
            $item->set('_run', $run);

            $pipeline = $this->resolver->resolve($item);
            if ($pipeline !== null) {
                $pipeline->run($item);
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

    /** @return iterable<int, Item> */
    abstract protected function loadItems(): iterable;
}
