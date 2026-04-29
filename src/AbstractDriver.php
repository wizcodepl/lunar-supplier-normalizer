<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

use WizcodePl\LunarProductNormalizer\Contracts\Pipeline;

/**
 * Driver = źródło State'ów + routing do pipeline'ów.
 *
 *   loadStates()    — skąd brać dane i jak skonstruować State (HTTP, plik, queue,
 *                     dedup, kształt initialnego bagu)
 *   pipelineFor()   — który pipeline przyjmuje dany State (zwraca null = skip)
 *
 * AbstractDriver::run() iteruje State'y z loadStates(), per State pyta pipelineFor(),
 * woła pipeline, respektuje limit. Zwraca PipelineRun z licznikami per stage + timing.
 *
 * Generator w loadStates() pozwala leniwe ładowanie (przy limicie driver przerywa
 * pętlę zanim subklasa załaduje wszystko).
 *
 * Subklasa MOŻE delegować routing do osobnego obiektu implementującego
 * Contracts\PipelineRouter — wtedy pipelineFor() zwraca `$this->router->route($state)`.
 * Albo decyduje inline. Paczka się nie wtrąca.
 */
abstract class AbstractDriver
{
    final public function run(?int $limit = null): PipelineRun
    {
        $run = new PipelineRun;
        $processed = 0;

        foreach ($this->loadStates() as $state) {
            $state->set('_run', $run);

            $pipeline = $this->pipelineFor($state);
            $pipeline?->run($state);

            $run->processed();

            $processed++;
            if ($limit !== null && $processed >= $limit) {
                break;
            }
        }

        $run->finish();

        return $run;
    }

    /**
     * @return iterable<int, State>
     */
    abstract protected function loadStates(): iterable;

    abstract protected function pipelineFor(State $state): ?Pipeline;
}
