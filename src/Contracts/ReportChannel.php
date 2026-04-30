<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Contracts;

use WizcodePl\LunarSupplierNormalizer\PipelineRun;

interface ReportChannel
{
    public function send(PipelineRun $run, string $driverName): void;
}
