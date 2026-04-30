<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures;

use Closure;
use WizcodePl\LaravelPipe\Contracts\Pipeline;
use WizcodePl\LaravelPipe\Contracts\PipelineResolver;
use WizcodePl\LaravelPipe\Item;

/**
 * Adapter Closure → PipelineResolver, used in tests so a resolver behaviour
 * can be wired in a single line without writing a per-test-case class.
 */
class ClosureResolver implements PipelineResolver
{
    /**
     * @param  Closure(Item): ?Pipeline  $fn
     */
    public function __construct(
        private readonly Closure $fn,
    ) {}

    public function resolve(Item $item): ?Pipeline
    {
        return ($this->fn)($item);
    }
}
