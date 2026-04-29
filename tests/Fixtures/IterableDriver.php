<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures;

use WizcodePl\LunarProductNormalizer\AbstractDriver;
use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;
use WizcodePl\LunarProductNormalizer\Contracts\PipelineRouter;
use WizcodePl\LunarProductNormalizer\State;

/**
 * Driver który po prostu yield-uje State'y z tablicy podanej przy konstrukcji,
 * a routing deleguje do wstrzykniętego PipelineRouter (test pokazuje, że taki układ
 * jest w pełni możliwy — paczka go nie wymaga, ale wspiera).
 */
class IterableDriver extends AbstractDriver
{
    /**
     * @param  iterable<int, State>  $states
     */
    public function __construct(
        private readonly PipelineRouter $router,
        private readonly iterable $states,
    ) {}

    protected function loadStates(): iterable
    {
        yield from $this->states;
    }

    protected function pipelineFor(State $state): ?Pipeline
    {
        return $this->router->route($state);
    }
}
