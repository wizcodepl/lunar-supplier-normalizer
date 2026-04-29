<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Contracts;

interface PipelineRouter
{
    public function route(array $rawData): ?Pipeline;
}
