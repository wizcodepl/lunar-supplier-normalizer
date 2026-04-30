<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures\Stages;

use WizcodePl\LaravelPipe\State;

class Append2Stage
{
    public static function run(State $state): void
    {
        $log = $state->get('log', []);
        $log[] = 'stage2';
        $state->set('log', $log);
    }
}
