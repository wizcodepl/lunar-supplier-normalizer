<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures;

use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;
use WizcodePl\LunarProductNormalizer\Contracts\PipelineRouter;
use WizcodePl\LunarProductNormalizer\State;

/**
 * Router który wszystkie State'y kieruje do tego samego pipeline'a.
 */
class PassthroughRouter implements PipelineRouter
{
    public function __construct(
        private readonly Pipeline $pipeline,
    ) {}

    public function route(State $state): ?Pipeline
    {
        return $this->pipeline;
    }
}
