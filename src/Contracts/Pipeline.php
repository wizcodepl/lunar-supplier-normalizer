<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Contracts;

use WizcodePl\LunarProductNormalizer\State;

interface Pipeline
{
    public function run(State $state): void;
}
