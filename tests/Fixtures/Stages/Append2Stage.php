<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages;

use WizcodePl\LunarProductNormalizer\State;

class Append2Stage
{
    public static function run(State $state): void
    {
        $log = $state->get('log', []);
        $log[] = 'stage2';
        $state->set('log', $log);
    }
}
