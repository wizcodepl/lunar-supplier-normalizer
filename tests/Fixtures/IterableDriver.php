<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Fixtures;

use Closure;
use WizcodePl\LunarSupplierNormalizer\AbstractDriver;
use WizcodePl\LunarSupplierNormalizer\Contracts\Pipeline;
use WizcodePl\LunarSupplierNormalizer\State;

/**
 * Driver that yields States from an array supplied at construction. For test
 * convenience it takes a closure as the routing function — wrapped in a
 * ClosureResolver to satisfy the AbstractDriver constructor signature.
 */
class IterableDriver extends AbstractDriver
{
    /**
     * @param  Closure(State): ?Pipeline  $routeFn
     * @param  iterable<int, State>  $states
     */
    public function __construct(
        Closure $routeFn,
        private readonly iterable $states,
    ) {
        parent::__construct(new ClosureResolver($routeFn));
    }

    protected function loadStates(): iterable
    {
        yield from $this->states;
    }
}
