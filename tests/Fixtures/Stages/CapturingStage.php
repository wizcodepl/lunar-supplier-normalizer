<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures\Stages;

use WizcodePl\LaravelPipe\State;

class CapturingStage
{
    /** @var array<int, mixed> */
    public static array $captured = [];

    public static function run(State $state): void
    {
        self::$captured[] = $state->get('_run');
    }

    public static function reset(): void
    {
        self::$captured = [];
    }
}
