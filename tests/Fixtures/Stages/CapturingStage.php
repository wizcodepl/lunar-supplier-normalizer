<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures\Stages;

use WizcodePl\LaravelPipe\Item;

class CapturingStage
{
    /** @var array<int, mixed> */
    public static array $captured = [];

    public static function run(Item $item): void
    {
        self::$captured[] = $item->get('_run');
    }

    public static function reset(): void
    {
        self::$captured = [];
    }
}
