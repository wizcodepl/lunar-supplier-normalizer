<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Contracts;

use WizcodePl\LaravelPipe\State;

interface PipelineResolver
{
    public function resolve(State $state): ?Pipeline;
}
