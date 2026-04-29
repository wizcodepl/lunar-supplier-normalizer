<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Contracts;

interface Pipeline
{
    public function run(array $rawData): void;
}
