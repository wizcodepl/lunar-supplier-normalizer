<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages;

use RuntimeException;
use WizcodePl\LunarProductNormalizer\State;

class ThrowingStage
{
    public static function run(State $state): void
    {
        throw new RuntimeException('boom');
    }
}
