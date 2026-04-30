<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures;

use Closure;
use WizcodePl\LaravelPipe\Contracts\Pipeline;
use WizcodePl\LaravelPipe\Contracts\PipelineResolver;
use WizcodePl\LaravelPipe\State;

/**
 * Adapter Closure → PipelineResolver, used in tests so a resolver behaviour
 * can be wired in a single line without writing a per-test-case class.
 */
class ClosureResolver implements PipelineResolver
{
    /**
     * @param  Closure(State): ?Pipeline  $fn
     */
    public function __construct(
        private readonly Closure $fn,
    ) {}

    public function resolve(State $state): ?Pipeline
    {
        return ($this->fn)($state);
    }
}
