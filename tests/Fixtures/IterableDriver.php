<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures;

use Closure;
use WizcodePl\LaravelPipe\AbstractDriver;
use WizcodePl\LaravelPipe\Contracts\Pipeline;
use WizcodePl\LaravelPipe\State;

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
