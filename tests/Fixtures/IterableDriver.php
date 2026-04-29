<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures;

use WizcodePl\LunarProductNormalizer\AbstractDriver;
use WizcodePl\LunarProductNormalizer\Contracts\PipelineRouter;
use WizcodePl\LunarProductNormalizer\State;

/**
 * Driver który po prostu yield-uje State'y z tablicy podanej przy konstrukcji.
 */
class IterableDriver extends AbstractDriver
{
    /**
     * @param  iterable<int, State>  $states
     */
    public function __construct(
        PipelineRouter $router,
        private readonly iterable $states,
    ) {
        parent::__construct($router);
    }

    protected function loadStates(): iterable
    {
        yield from $this->states;
    }
}
