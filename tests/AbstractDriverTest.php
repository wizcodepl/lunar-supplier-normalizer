<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LunarSupplierNormalizer\State;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\IterableDriver;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\Append1Stage;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\CapturingStage;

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
        $driver = new IterableDriver(fn () => $pipeline, [
            new State(['id' => 1, 'log' => []]),
            new State(['id' => 2, 'log' => []]),
            new State(['id' => 3, 'log' => []]),
        ]);

        $run = $driver->run();

        $this->assertSame(3, $run->getProcessed());
        $this->assertSame(3, $run->statsFor(Append1Stage::class)['entered']);
        $this->assertSame(3, $run->statsFor(Append1Stage::class)['succeeded']);
    }

    public function test_respects_limit_and_stops_iterating_early(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);

        $generator = (function () {
            for ($i = 1; $i <= 100; $i++) {
                yield new State(['id' => $i, 'log' => []]);
            }
        })();

        $driver = new IterableDriver(fn () => $pipeline, $generator);

        $run = $driver->run(limit: 5);

        $this->assertSame(5, $run->getProcessed());
        $this->assertSame(5, $run->statsFor(Append1Stage::class)['entered']);
    }

    public function test_skips_state_when_route_returns_null(): void
    {
        $driver = new IterableDriver(fn () => null, [
            new State(['id' => 1]),
            new State(['id' => 2]),
        ]);

        $run = $driver->run();

        $this->assertSame(2, $run->getProcessed(), 'processed counts every record the driver iterates over, regardless of resolver outcome');
        $this->assertSame(2, $run->getUnrouted(), 'both records had no pipeline → unrouted=2');
        $this->assertSame([], $run->getStages(), 'resolver returned null → no pipeline ran → stages remain empty');
    }

    public function test_unrouted_zero_when_all_states_are_routed(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $driver = new IterableDriver(fn () => $pipeline, [
            new State(['id' => 1, 'log' => []]),
            new State(['id' => 2, 'log' => []]),
        ]);

        $run = $driver->run();

        $this->assertSame(2, $run->getProcessed());
        $this->assertSame(0, $run->getUnrouted());
    }

    public function test_unrouted_counts_only_null_returns(): void
    {
        // routeFn: pierwszy state → pipeline, drugi → null, trzeci → pipeline
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $i = 0;
        $driver = new IterableDriver(
            function () use ($pipeline, &$i) {
                $i++;

                return $i === 2 ? null : $pipeline;
            },
            [
                new State(['id' => 1, 'log' => []]),
                new State(['id' => 2, 'log' => []]),
                new State(['id' => 3, 'log' => []]),
            ],
        );

        $run = $driver->run();

        $this->assertSame(3, $run->getProcessed());
        $this->assertSame(1, $run->getUnrouted());
        $this->assertSame(2, $run->statsFor(Append1Stage::class)['entered']);
    }

    public function test_injects_pipeline_run_into_each_state(): void
    {
        $pipeline = new RecordingPipeline([CapturingStage::class]);
        $driver = new IterableDriver(fn () => $pipeline, [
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
        $driver = new IterableDriver(fn () => null, []);

        $run = $driver->run();

        $this->assertNotNull($run->getFinishedAt());
        $this->assertGreaterThanOrEqual(0.0, $run->duration());
    }

    public function test_handles_empty_state_stream(): void
    {
        $driver = new IterableDriver(fn () => null, []);

        $run = $driver->run();

        $this->assertSame(0, $run->getProcessed());
        $this->assertSame([], $run->getStages());
    }
}
