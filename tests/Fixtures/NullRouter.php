<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures;

use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;
use WizcodePl\LunarProductNormalizer\Contracts\PipelineRouter;
use WizcodePl\LunarProductNormalizer\State;

/**
 * Router który dla każdego State'a zwraca null (rekord przechodzi przez Drivera
 * ale nie ląduje w żadnym pipeline'ie).
 */
class NullRouter implements PipelineRouter
{
    public function route(State $state): ?Pipeline
    {
        return null;
    }
}
