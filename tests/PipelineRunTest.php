<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LunarSupplierNormalizer\PipelineRun;

class PipelineRunTest extends TestCase
{
    public function test_counters_start_at_zero_for_unknown_stage(): void
    {
        $run = new PipelineRun;

        $this->assertSame(
            ['entered' => 0, 'succeeded' => 0, 'failed' => 0, 'duration' => 0.0],
            $run->statsFor('UnknownStage'),
        );
        $this->assertSame(0, $run->getProcessed());
        $this->assertSame([], $run->getStages());
    }

    public function test_entered_and_succeeded_increment_independently(): void
    {
        $run = new PipelineRun;
        $run->entered('Stage');
        $run->entered('Stage');
        $run->succeeded('Stage');

        $stats = $run->statsFor('Stage');
        $this->assertSame(2, $stats['entered']);
        $this->assertSame(1, $stats['succeeded']);
    }

    public function test_failed_increments(): void
    {
        $run = new PipelineRun;
        $run->entered('Stage');
        $run->failed('Stage');
        $run->entered('Stage');
        $run->failed('Stage');

        $stats = $run->statsFor('Stage');
        $this->assertSame(2, $stats['entered']);
        $this->assertSame(2, $stats['failed']);
    }

    public function test_failures_collection_starts_empty_and_records_payloads_in_order(): void
    {
        $run = new PipelineRun;
        $this->assertSame([], $run->getFailures());

        $run->recordFailure(['stage' => 'A', 'sku' => 'one']);
        $run->recordFailure(['stage' => 'B', 'sku' => 'two', 'context' => ['k' => 'v']]);

        $this->assertSame([
            ['stage' => 'A', 'sku' => 'one'],
            ['stage' => 'B', 'sku' => 'two', 'context' => ['k' => 'v']],
        ], $run->getFailures());
    }

    public function test_stage_duration_accumulates(): void
    {
        $run = new PipelineRun;
        $run->stageDuration('Stage', 0.5);
        $run->stageDuration('Stage', 0.3);

        $this->assertEqualsWithDelta(0.8, $run->statsFor('Stage')['duration'], 0.0001);
    }

    public function test_processed_counter_increments_per_call(): void
    {
        $run = new PipelineRun;
        $this->assertSame(0, $run->getProcessed());

        $run->processed();
        $run->processed();

        $this->assertSame(2, $run->getProcessed());
    }

    public function test_unrouted_counter_increments_per_call(): void
    {
        $run = new PipelineRun;
        $this->assertSame(0, $run->getUnrouted());

        $run->unrouted();
        $run->unrouted();
        $run->unrouted();

        $this->assertSame(3, $run->getUnrouted());
    }

    public function test_duration_grows_during_run(): void
    {
        $run = new PipelineRun;
        usleep(10_000);

        $duration = $run->duration();

        $this->assertGreaterThan(0.005, $duration);
        $this->assertLessThan(1.0, $duration);
    }

    public function test_finish_freezes_duration(): void
    {
        $run = new PipelineRun;
        usleep(10_000);
        $run->finish();

        $captured = $run->duration();
        usleep(50_000);

        $this->assertEqualsWithDelta($captured, $run->duration(), 0.0001);
    }

    public function test_started_at_is_set_immediately_finished_at_after_finish(): void
    {
        $run = new PipelineRun;

        $this->assertInstanceOf(\DateTimeImmutable::class, $run->getStartedAt());
        $this->assertNull($run->getFinishedAt());

        $run->finish();
        $this->assertInstanceOf(\DateTimeImmutable::class, $run->getFinishedAt());
    }

    public function test_to_array_serialization(): void
    {
        $run = new PipelineRun;
        $run->entered('Stage');
        $run->succeeded('Stage');
        $run->stageDuration('Stage', 0.1);
        $run->processed();
        $run->finish();

        $array = $run->toArray();

        $this->assertArrayHasKey('started_at', $array);
        $this->assertArrayHasKey('finished_at', $array);
        $this->assertArrayHasKey('duration', $array);
        $this->assertSame(1, $array['processed']);
        $this->assertSame(1, $array['stages']['Stage']['entered']);
        $this->assertSame(1, $array['stages']['Stage']['succeeded']);
    }

    public function test_get_stages_returns_buckets_in_insertion_order(): void
    {
        $run = new PipelineRun;
        $run->entered('B');
        $run->entered('A');

        $this->assertSame(['B', 'A'], array_keys($run->getStages()));
    }
}
