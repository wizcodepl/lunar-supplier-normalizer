<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures\Stages;

use WizcodePl\LaravelPipe\Item;

class FailingStage
{
    public static function run(Item $item): void
    {
        $item->fail('failed via state');
    }
}
