<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Contracts;

use WizcodePl\LunarProductNormalizer\State;

interface PipelineRouter
{
    public function route(State $state): ?Pipeline;
}
