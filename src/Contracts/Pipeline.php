<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Contracts;

use WizcodePl\LaravelPipe\State;

interface Pipeline
{
    public function run(State $state): void;
}
