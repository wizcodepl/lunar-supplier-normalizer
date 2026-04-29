<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures;

use Closure;
use WizcodePl\LunarProductNormalizer\AbstractDriver;
use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;
use WizcodePl\LunarProductNormalizer\State;

/**
 * Driver który po prostu yield-uje State'y z tablicy podanej przy konstrukcji,
 * a routing deleguje do closure (`$routeFn(State): ?Pipeline`). Dzięki temu test
 * może w jednej linii skonfigurować "wszystko leci do tego pipeline'a" albo
 * "wszystko zwraca null", bez osobnych klas Routera.
 */
class IterableDriver extends AbstractDriver
{
    /**
     * @param  iterable<int, State>  $states
     * @param  Closure(State): ?Pipeline  $routeFn
     */
    public function __construct(
        private readonly Closure $routeFn,
        private readonly iterable $states,
    ) {}

    protected function loadStates(): iterable
    {
        yield from $this->states;
    }

    protected function pipelineFor(State $state): ?Pipeline
    {
        return ($this->routeFn)($state);
    }
}
