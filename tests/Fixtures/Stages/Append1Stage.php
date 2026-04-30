<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages;

use WizcodePl\LunarSupplierNormalizer\State;

class Append1Stage
{
    public static function run(State $state): void
    {
        $log = $state->get('log', []);
        $log[] = 'stage1';
        $state->set('log', $log);
    }
}
