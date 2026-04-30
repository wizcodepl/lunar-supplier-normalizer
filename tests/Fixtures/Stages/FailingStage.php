<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages;

use WizcodePl\LunarSupplierNormalizer\State;

class FailingStage
{
    public static function run(State $state): void
    {
        $state->fail('failed via state');
    }
}
