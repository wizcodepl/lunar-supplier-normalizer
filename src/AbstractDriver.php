<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

use WizcodePl\LunarProductNormalizer\Contracts\PipelineRouter;

/**
 * Driver = źródło rekordów dla normalizera. Konkretny driver (per dostawca) implementuje
 * loadRecords() — odpowiada za to skąd brać produkty (HTTP, plik, queue, cokolwiek).
 *
 * AbstractDriver::run() bierze rekord po rekordzie, deduplikuje po `uniqueBy()`,
 * stosuje limit, buduje State, pyta Router o pipeline, woła pipeline. Nic Laravel-owego,
 * nic Lunar-owego — pure PHP. Generator w loadRecords() pozwala leniwe ładowanie.
 */
abstract class AbstractDriver
{
    public function __construct(
        protected readonly PipelineRouter $router,
    ) {}

    final public function run(?int $limit = null): void
    {
        $seen = [];
        $processed = 0;

        foreach ($this->loadRecords() as $record) {
            $id = $record[$this->uniqueBy()] ?? null;
            if ($id !== null) {
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
            }

            $state = new State(['rawData' => $record]);
            $pipeline = $this->router->route($state);
            $pipeline?->run($state);

            $processed++;
            if ($limit !== null && $processed >= $limit) {
                return;
            }
        }
    }

    /**
     * Yield-uje surowe rekordy z dostawcy. Generator → ładowanie leniwe (przy limicie
     * driver przerywa pętlę zanim załaduje wszystko).
     *
     * @return iterable<int, array<string, mixed>>
     */
    abstract protected function loadRecords(): iterable;

    /**
     * Klucz po którym deduplikujemy rekordy w obrębie jednego run(). Domyślnie 'Id'.
     */
    protected function uniqueBy(): string
    {
        return 'Id';
    }
}
