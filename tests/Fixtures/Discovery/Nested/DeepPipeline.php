<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures\Discovery\Nested;

use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;
use WizcodePl\LunarProductNormalizer\State;

class DeepPipeline implements Pipeline
{
    public function run(State $state): void
    {
        // no-op
    }
}
