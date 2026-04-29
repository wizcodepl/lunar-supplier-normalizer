<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages;

use WizcodePl\LunarProductNormalizer\State;

class Append1Stage
{
    public static function run(State $state): void
    {
        $log = $state->get('log', []);
        $log[] = 'stage1';
        $state->set('log', $log);
    }
}
