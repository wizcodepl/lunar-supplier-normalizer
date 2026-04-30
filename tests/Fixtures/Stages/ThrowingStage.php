<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages;

use RuntimeException;
use WizcodePl\LunarSupplierNormalizer\State;

class ThrowingStage
{
    public static function run(State $state): void
    {
        throw new RuntimeException('boom');
    }
}
