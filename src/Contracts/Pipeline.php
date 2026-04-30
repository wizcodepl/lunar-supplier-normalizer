<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Contracts;

use WizcodePl\LaravelPipe\Item;

interface Pipeline
{
    public function run(Item $item): void;
}
