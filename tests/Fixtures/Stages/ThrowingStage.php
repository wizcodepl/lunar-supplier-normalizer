<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures\Stages;

use RuntimeException;
use WizcodePl\LaravelPipe\Item;

class ThrowingStage
{
    public static function run(Item $item): void
    {
        throw new RuntimeException('boom');
    }
}
