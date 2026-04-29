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
 *   duration — łączny czas (sekundy, float) spędzony w tym stage'u przez wszystkie rekordy
 *
 * Dla każdego rekordu: dokładnie jeden stage dostaje exited (gdy rekord przeszedł
 * cały pipeline — to ostatni stage), albo dokładnie jeden stopped/failed (i żaden
 * stage po nim już nie dostaje entered). Czyli per rekord łączna suma stopped+failed
 * wynosi 0 lub 1, a entered-exited mówi "zatrzymało się TUTAJ".
 *
 * Driver na końcu woła finish() — domyka timestamp i zatrzymuje stoper.
 */
final class PipelineRun
{
    /** @var array<class-string, array{entered: int, exited: int, stopped: int, failed: int, duration: float}> */
    private array $stages = [];

    private \DateTimeImmutable $startedAt;

    private ?\DateTimeImmutable $finishedAt = null;

    private float $startedAtMicro;

    private ?float $finishedAtMicro = null;

    private int $processed = 0;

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

    public function stageDuration(string $stage, float $seconds): void
    {
        $this->ensureBucket($stage);
        $this->stages[$stage]['duration'] += $seconds;
    }

    public function processed(): void
    {
        $this->processed++;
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

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    /**
     * Łączny czas trwania w sekundach. Jeśli finish() nie był wołany, zwraca czas
     * od start do teraz — przydatne do progressu w trakcie długiego runa.
     */
    public function duration(): float
    {
        return ($this->finishedAtMicro ?? microtime(true)) - $this->startedAtMicro;
    }

    /**
     * @return array{entered: int, exited: int, stopped: int, failed: int, duration: float}
     */
    public function statsFor(string $stage): array
    {
        return $this->stages[$stage] ?? ['entered' => 0, 'exited' => 0, 'stopped' => 0, 'failed' => 0, 'duration' => 0.0];
    }

    /**
     * @return array<class-string, array{entered: int, exited: int, stopped: int, failed: int, duration: float}>
     */
    public function getStages(): array
    {
        return $this->stages;
    }

    /**
     * @return array{started_at: string, finished_at: ?string, duration: float, processed: int, stages: array<class-string, array{entered: int, exited: int, stopped: int, failed: int, duration: float}>}
     */
    public function toArray(): array
    {
        return [
            'started_at' => $this->startedAt->format(\DateTimeInterface::ATOM),
            'finished_at' => $this->finishedAt?->format(\DateTimeInterface::ATOM),
            'duration' => $this->duration(),
            'processed' => $this->processed,
            'stages' => $this->stages,
        ];
    }

    private function ensureBucket(string $stage): void
    {
        if (! isset($this->stages[$stage])) {
            $this->stages[$stage] = ['entered' => 0, 'exited' => 0, 'stopped' => 0, 'failed' => 0, 'duration' => 0.0];
        }
    }
}
