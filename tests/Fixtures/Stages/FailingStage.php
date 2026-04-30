<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures\Stages;

use WizcodePl\LaravelPipe\State;

class FailingStage
{
    public static function run(State $state): void
    {
        $state->fail('failed via state');
    }
}
