<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures;

use Closure;
use WizcodePl\LaravelPipe\AbstractDriver;
use WizcodePl\LaravelPipe\Contracts\Pipeline;
use WizcodePl\LaravelPipe\Item;

/**
 * Driver that yields Items from an array supplied at construction. For test
 * convenience it takes a closure as the routing function — wrapped in a
 * ClosureResolver to satisfy the AbstractDriver constructor signature.
 */
class IterableDriver extends AbstractDriver
{
    /**
     * @param  Closure(Item): ?Pipeline  $routeFn
     * @param  iterable<int, Item>  $items
     */
    public function __construct(
        Closure $routeFn,
        private readonly iterable $items,
    ) {
        parent::__construct(new ClosureResolver($routeFn));
    }

    protected function loadItems(): iterable
    {
        yield from $this->items;
    }
}
