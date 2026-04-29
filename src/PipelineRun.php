<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

/**
 * Statystyka jednego przebiegu Drivera. Driver tworzy obiekt i wrzuca go w State
 * (klucz `_run`), AbstractPipeline po kolei tickuje liczniki per stage:
 *
 *   entered  — ile rekordów weszło do stage'a (zaraz przed wywołaniem)
 *   exited   — ile wyszło zdrowo (poszło dalej)
 *   stopped  — ile się tu grzecznie zatrzymało (state->stop())
 *   failed   — ile wybuchło wyjątkiem
 *
 * Dla każdego rekordu: dokładnie jeden stage dostaje exited (gdy rekord przeszedł
 * cały pipeline — to ostatni stage), albo dokładnie jeden stopped/failed (i żaden
 * stage po nim już nie dostaje entered). Czyli per rekord łączna suma stopped+failed
 * wynosi 0 lub 1, a entered-exited mówi "zatrzymało się TUTAJ".
 *
 * Driver na końcu woła finish() — domyka timestamp.
 */
final class PipelineRun
{
    /** @var array<class-string, array{entered: int, exited: int, stopped: int, failed: int}> */
    private array $stages = [];

    private \DateTimeImmutable $startedAt;

    private ?\DateTimeImmutable $finishedAt = null;

    private int $processed = 0;

    public function __construct()
    {
        $this->startedAt = new \DateTimeImmutable;
    }

    public function entered(string $stage): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['entered']++;
    }

    public function exited(string $stage): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['exited']++;
    }

    public function stopped(string $stage): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['stopped']++;
    }

    public function failed(string $stage): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['failed']++;
    }

    public function processed(): void
    {
        $this->processed++;
    }

    public function finish(): void
    {
        $this->finishedAt = new \DateTimeImmutable;
    }

    public function getProcessed(): int
    {
        return $this->processed;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    /**
     * @return array{entered: int, exited: int, stopped: int, failed: int}
     */
    public function statsFor(string $stage): array
    {
        return $this->stages[$stage] ?? ['entered' => 0, 'exited' => 0, 'stopped' => 0, 'failed' => 0];
    }

    /**
     * @return array<class-string, array{entered: int, exited: int, stopped: int, failed: int}>
     */
    public function getStages(): array
    {
        return $this->stages;
    }

    /**
     * @return array{started_at: string, finished_at: ?string, processed: int, stages: array<class-string, array{entered: int, exited: int, stopped: int, failed: int}>}
     */
    public function toArray(): array
    {
        return [
            'started_at' => $this->startedAt->format(\DateTimeInterface::ATOM),
            'finished_at' => $this->finishedAt?->format(\DateTimeInterface::ATOM),
            'processed' => $this->processed,
            'stages' => $this->stages,
        ];
    }

    private function ensureBucket(string $stage): void
    {
        if (! isset($this->stages[$stage])) {
            $this->stages[$stage] = ['entered' => 0, 'exited' => 0, 'stopped' => 0, 'failed' => 0];
        }
    }
}
