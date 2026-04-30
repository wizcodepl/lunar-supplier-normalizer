<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LunarSupplierNormalizer\PipelineRun;
use WizcodePl\LunarSupplierNormalizer\State;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\RecordingPipeline;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\Append1Stage;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\Append2Stage;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\FailingStage;
use WizcodePl\LunarSupplierNormalizer\Tests\Fixtures\Stages\ThrowingStage;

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

    public function test_state_fail_short_circuits_chain_and_calls_on_stage_error(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, FailingStage::class, Append2Stage::class]);
        $state = new State(['log' => []]);

        $pipeline->run($state);

        $this->assertSame(['stage1'], $state->get('log'));
        $this->assertCount(1, $pipeline->errors);
        $this->assertSame(FailingStage::class, $pipeline->errors[0]['stage']);
        $this->assertSame('failed via state', $pipeline->errors[0]['message']);
    }

    public function test_records_pipeline_run_counters_on_happy_path(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, Append2Stage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);

        $this->assertSame(1, $run->statsFor(Append1Stage::class)['entered']);
        $this->assertSame(1, $run->statsFor(Append1Stage::class)['succeeded']);
        $this->assertSame(1, $run->statsFor(Append2Stage::class)['entered']);
        $this->assertSame(1, $run->statsFor(Append2Stage::class)['succeeded']);
    }

    public function test_records_failed_stage_and_skips_rest(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, ThrowingStage::class, Append2Stage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);

        $this->assertSame(1, $run->statsFor(Append1Stage::class)['succeeded']);
        $this->assertSame(1, $run->statsFor(ThrowingStage::class)['entered']);
        $this->assertSame(1, $run->statsFor(ThrowingStage::class)['failed']);
        $this->assertSame(0, $run->statsFor(ThrowingStage::class)['succeeded']);
        $this->assertSame(0, $run->statsFor(Append2Stage::class)['entered'], 'Stages after a failed stage must not be entered');
    }

    public function test_state_fail_records_failed_stage_and_skips_rest(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class, FailingStage::class, Append2Stage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);

        $this->assertSame(1, $run->statsFor(FailingStage::class)['failed']);
        $this->assertSame(0, $run->statsFor(FailingStage::class)['succeeded']);
        $this->assertSame(0, $run->statsFor(Append2Stage::class)['entered']);
    }

    public function test_records_failure_payload_with_state_context(): void
    {
        $pipeline = new RecordingPipeline([FailingStage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);

        $failures = $run->getFailures();
        $this->assertCount(1, $failures);
        $this->assertSame(FailingStage::class, $failures[0]['stage']);
        $this->assertSame('failed via state', $failures[0]['message']);
        $this->assertSame([], $failures[0]['context']);
    }

    public function test_throwing_stage_failure_record_has_empty_context(): void
    {
        $pipeline = new RecordingPipeline([ThrowingStage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);

        $failures = $run->getFailures();
        $this->assertCount(1, $failures);
        $this->assertSame(ThrowingStage::class, $failures[0]['stage']);
        $this->assertSame('boom', $failures[0]['message']);
        $this->assertSame([], $failures[0]['context']);
    }

    public function test_records_per_stage_duration(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $run = new PipelineRun;
        $state = new State(['log' => [], '_run' => $run]);

        $pipeline->run($state);
        $pipeline->run(new State(['log' => [], '_run' => $run]));

        $this->assertGreaterThanOrEqual(0.0, $run->statsFor(Append1Stage::class)['duration']);
        $this->assertSame(2, $run->statsFor(Append1Stage::class)['succeeded']);
    }

    public function test_works_without_pipeline_run_in_state(): void
    {
        $pipeline = new RecordingPipeline([Append1Stage::class]);
        $state = new State(['log' => []]);

        $pipeline->run($state);

        $this->assertSame(['stage1'], $state->get('log'));
    }
}
