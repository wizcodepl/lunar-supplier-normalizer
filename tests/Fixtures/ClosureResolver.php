<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Fixtures;

use Closure;
use WizcodePl\LunarSupplierNormalizer\Contracts\Pipeline;
use WizcodePl\LunarSupplierNormalizer\Contracts\PipelineResolver;
use WizcodePl\LunarSupplierNormalizer\State;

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
