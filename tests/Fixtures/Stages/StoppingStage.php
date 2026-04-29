<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages;

use WizcodePl\LunarProductNormalizer\State;

class StoppingStage
{
    public static function run(State $state): void
    {
        $log = $state->get('log', []);
        $log[] = 'stopped';
        $state->set('log', $log);
        $state->stop();
    }
}
