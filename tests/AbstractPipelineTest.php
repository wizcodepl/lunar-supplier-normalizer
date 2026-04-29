<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LunarProductNormalizer\PipelineRun;
use WizcodePl\LunarProductNormalizer\State;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages\Append1Stage;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages\Append2Stage;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages\StoppingStage;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Stages\ThrowingStage;

class AbstractPipelineTest extends TestCase
{
    public function test_runs_all_stages_in_declared_order(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, Append2Stage::class]);
        $state = new State(['log' => []]);

        $pipeline->run($state);

        $this->assertSame(['stage1', 'stage2'], $state->get('log'));
        $this->assertSame([], $pipeline->errors);
    }

    public function test_short_circuits_when_state_is_stopped(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, StoppingStage::class, Append2Stage::class]);
        $state = new State(['log' => []]);

        $pipeline->run($state);

        $this->assertSame(['stage1', 'stopped'], $state->get('log'));
        $this->assertTrue($state->isStopped());
    }

    public function test_calls_on_stage_error_when_stage_throws_and_stops_chain(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, ThrowingStage::class, Append2Stage::class]);
        $state = new State(['log' => []]);

        $pipeline->run($state);

        $this->assertSame(['stage1'], $state->get('log'));
        $this->assertCount(1, $pipeline->errors);
        $this->assertSame(ThrowingStage::class, $pipeline->errors[0]['stage']);
        $this->assertSame('boom', $pipeline->errors[0]['message']);
    }

    public function test_records_pipeline_run_counters_on_happy_path(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, Append2Stage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);

        $this->assertSame(1, $run->statsFor(Append1Stage::class)['entered']);
        $this->assertSame(1, $run->statsFor(Append1Stage::class)['exited']);
        $this->assertSame(1, $run->statsFor(Append2Stage::class)['entered']);
        $this->assertSame(1, $run->statsFor(Append2Stage::class)['exited']);
    }

    public function test_records_failed_stage_and_skips_rest(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, ThrowingStage::class, Append2Stage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);

        $this->assertSame(1, $run->statsFor(Append1Stage::class)['exited']);
        $this->assertSame(1, $run->statsFor(ThrowingStage::class)['entered']);
        $this->assertSame(1, $run->statsFor(ThrowingStage::class)['failed']);
        $this->assertSame(0, $run->statsFor(ThrowingStage::class)['exited']);
        $this->assertSame(0, $run->statsFor(Append2Stage::class)['entered'], 'Stage po failed nie powinien wejść');
    }

    public function test_records_stopped_stage_and_skips_rest(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, StoppingStage::class, Append2Stage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);

        $this->assertSame(1, $run->statsFor(StoppingStage::class)['stopped']);
        $this->assertSame(0, $run->statsFor(StoppingStage::class)['exited']);
        $this->assertSame(0, $run->statsFor(Append2Stage::class)['entered'], 'Stage po stopped nie powinien wejść');
    }

    public function test_accumulates_per_stage_duration(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);
        $pipeline->run(new State(['log' => [], '_run' => $run]));

        $this->assertGreaterThan(0.0, $run->statsFor(Append1Stage::class)['duration']);
    }

    public function test_works_without_pipeline_run_in_state(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $state = new State(['log' => []]);

        $pipeline->run($state); // bez `_run` w State, nie wybucha

        $this->assertSame(['stage1'], $state->get('log'));
    }
}
