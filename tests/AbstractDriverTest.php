<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LunarProductNormalizer\State;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\IterableDriver;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\NullRouter;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\PassthroughRouter;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages\Append1Stage;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages\CapturingStage;

class AbstractDriverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        CapturingStage::reset();
    }

    public function test_runs_each_state_through_routed_pipeline(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $router = new PassthroughRouter($pipeline);
        $driver = new IterableDriver($router, [
            new State(['id' => 1, 'log' => []]),
            new State(['id' => 2, 'log' => []]),
            new State(['id' => 3, 'log' => []]),
        ]);

        $run = $driver->run();

        $this->assertSame(3, $run->getProcessed());
        $this->assertSame(3, $run->statsFor(Append1Stage::class)['entered']);
        $this->assertSame(3, $run->statsFor(Append1Stage::class)['exited']);
    }

    public function test_respects_limit_and_stops_iterating_early(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $router = new PassthroughRouter($pipeline);

        $generator = (function () {
            for ($i = 1; $i <= 100; $i++) {
                yield new State(['id' => $i, 'log' => []]);
            }
        })();

        $driver = new IterableDriver($router, $generator);

        $run = $driver->run(limit: 5);

        $this->assertSame(5, $run->getProcessed());
        $this->assertSame(5, $run->statsFor(Append1Stage::class)['entered']);
    }

    public function test_skips_state_when_router_returns_null(): void
    {
        $router = new NullRouter;
        $driver = new IterableDriver($router, [
            new State(['id' => 1]),
            new State(['id' => 2]),
        ]);

        $run = $driver->run();

        $this->assertSame(2, $run->getProcessed(), 'processed liczy wszystko co driver iteruje, niezależnie od routera');
        $this->assertSame([], $run->getStages(), 'router zwrócił null → żaden pipeline nie odpalił, stages puste');
    }

    public function test_injects_pipeline_run_into_each_state(): void
    {
        $pipeline = new RecordingPipeline([CapturingStage::class]);
        $router = new PassthroughRouter($pipeline);
        $driver = new IterableDriver($router, [
            new State(['id' => 1]),
            new State(['id' => 2]),
        ]);

        $run = $driver->run();

        $this->assertCount(2, CapturingStage::$captured);
        $this->assertSame($run, CapturingStage::$captured[0]);
        $this->assertSame($run, CapturingStage::$captured[1]);
    }

    public function test_returns_pipeline_run_with_finished_at_set(): void
    {
        $driver = new IterableDriver(new NullRouter, []);

        $run = $driver->run();

        $this->assertNotNull($run->getFinishedAt());
        $this->assertGreaterThanOrEqual(0.0, $run->duration());
    }

    public function test_handles_empty_state_stream(): void
    {
        $driver = new IterableDriver(new NullRouter, []);

        $run = $driver->run();

        $this->assertSame(0, $run->getProcessed());
        $this->assertSame([], $run->getStages());
    }
}
