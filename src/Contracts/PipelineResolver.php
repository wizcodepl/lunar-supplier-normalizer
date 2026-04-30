<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Contracts;

use WizcodePl\LunarSupplierNormalizer\State;

interface PipelineResolver
{
    public function resolve(State $state): ?Pipeline;
}
