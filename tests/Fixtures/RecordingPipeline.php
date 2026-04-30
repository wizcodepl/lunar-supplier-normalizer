<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests\Fixtures;

use WizcodePl\LunarSupplierNormalizer\AbstractPipeline;
use WizcodePl\LunarSupplierNormalizer\State;

class RecordingPipeline extends AbstractPipeline
{
    /** @var array<int, array{stage: string, message: string}> */
    public array $errors = [];

    /**
     * @param  array<int, class-string>  $stagesList
     */
    public function __construct(
        private readonly array $stagesList,
    ) {}

    protected function stages(): array
    {
        return $this->stagesList;
    }

    protected function onStageError(string $stage, \Throwable $e, State $state): void
    {
        $this->errors[] = ['stage' => $stage, 'message' => $e->getMessage()];
    }
}
