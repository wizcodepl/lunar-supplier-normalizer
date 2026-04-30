<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests\Fixtures\Stages;

use WizcodePl\LaravelPipe\Item;

class Append2Stage
{
    public static function run(Item $item): void
    {
        $log = $item->get('log', []);
        $log[] = 'stage2';
        $item->set('log', $log);
    }
}
