<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures\Stages;

use RuntimeException;
use WizcodePl\LaravelPipe\State;

class ThrowingStage
{
    public static function run(State $state): void
    {
        throw new RuntimeException('boom');
    }
}
