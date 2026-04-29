<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

use WizcodePl\LunarProductNormalizer\Contracts\PipelineRouter;

/**
 * Driver = źródło State'ów dla normalizera. Konkretny driver (per dostawca) implementuje
 * loadStates() — odpowiada za to skąd brać dane i jak skonstruować z nich początkowy State
 * (HTTP, plik, queue, cokolwiek + ewentualny dedup, kształt initialnego bagu).
 *
 * AbstractDriver::run() iteruje State'y, pyta Router o pipeline, woła pipeline, respektuje
 * limit. Nic o kształcie rekordów dostawcy nie wie — to detal subklasy.
 *
 * Generator w loadStates() pozwala leniwe ładowanie (przy limicie driver przerywa pętlę
 * zanim subklasa załaduje wszystko).
 */
abstract class AbstractDriver
{
    public function __construct(
        protected readonly PipelineRouter $router,
    ) {}

    final public function run(?int $limit = null): void
    {
        $processed = 0;

        foreach ($this->loadStates() as $state) {
            $pipeline = $this->router->route($state);
            $pipeline?->run($state);

            $processed++;
            if ($limit !== null && $processed >= $limit) {
                return;
            }
        }
    }

    /**
     * @return iterable<int, State>
     */
    abstract protected function loadStates(): iterable;
}
