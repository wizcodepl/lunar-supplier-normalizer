<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer;

final class PipelineRun
{
    /** @var array<string, array{entered: int, succeeded: int, failed: int, duration: float}> */
    private array $stages = [];

    /** @var array<int, array<string, mixed>> */
    private array $failures = [];

    private \DateTimeImmutable $startedAt;

    private ?\DateTimeImmutable $finishedAt = null;

    private float $startedAtMicro;

    private ?float $finishedAtMicro = null;

    private int $processed = 0;

    private int $unrouted = 0;

    public function __construct()
    {
        $this->startedAt = new \DateTimeImmutable;
        $this->startedAtMicro = microtime(true);
    }

    public function entered(string $stage): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['entered']++;
    }

    public function succeeded(string $stage): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['succeeded']++;
    }

    public function failed(string $stage): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['failed']++;
    }

    /** @param array<string, mixed> $payload */
    public function recordFailure(array $payload): void
    {
        $this->failures[] = $payload;
    }

    /** @return array<int, array<string, mixed>> */
    public function getFailures(): array
    {
        return $this->failures;
    }

    public function stageDuration(string $stage, float $seconds): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['duration'] += $seconds;
    }

    public function processed(): void
    {
        $this->processed++;
    }

    public function unrouted(): void
    {
        $this->unrouted++;
    }

    public function finish(): void
    {
        $this->finishedAt = new \DateTimeImmutable;
        $this->finishedAtMicro = microtime(true);
    }

    public function getProcessed(): int
    {
        return $this->processed;
    }

    public function getUnrouted(): int
    {
        return $this->unrouted;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    public function duration(): float
    {
        return ($this->finishedAtMicro ?? microtime(true)) - $this->startedAtMicro;
    }

    /** @return array{entered: int, succeeded: int, failed: int, duration: float} */
    public function statsFor(string $stage): array
    {
        return $this->stages[$stage] ?? ['entered' => 0, 'succeeded' => 0, 'failed' => 0, 'duration' => 0.0];
    }

    /** @return array<string, array{entered: int, succeeded: int, failed: int, duration: float}> */
    public function getStages(): array
    {
        return $this->stages;
    }

    /** @return array{started_at: string, finished_at: ?string, duration: float, processed: int, unrouted: int, stages: array<string, array{entered: int, succeeded: int, failed: int, duration: float}>} */
    public function toArray(): array
    {
        return [
            'started_at' => $this->startedAt->format(\DateTimeInterface::ATOM),
            'finished_at' => $this->finishedAt?->format(\DateTimeInterface::ATOM),
            'duration' => $this->duration(),
            'processed' => $this->processed,
            'unrouted' => $this->unrouted,
            'stages' => $this->stages,
        ];
    }

    private function ensureBucket(string $stage): void
    {
        if (! isset($this->stages[$stage])) {
            $this->stages[$stage] = ['entered' => 0, 'succeeded' => 0, 'failed' => 0, 'duration' => 0.0];
        }
    }
}
