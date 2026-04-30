<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Contracts;

use WizcodePl\LaravelPipe\Item;

interface PipelineResolver
{
    public function resolve(Item $item): ?Pipeline;
}
