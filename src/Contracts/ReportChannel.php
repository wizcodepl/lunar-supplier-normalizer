<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Contracts;

use WizcodePl\LaravelPipe\PipelineRun;

interface ReportChannel
{
    public function send(PipelineRun $run, string $driverName): void;
}
