<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Contracts;

use WizcodePl\LunarSupplierNormalizer\State;

interface Pipeline
{
    public function run(State $state): void;
}
