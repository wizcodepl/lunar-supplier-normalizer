<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LunarProductNormalizer\PipelineDiscovery;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Discovery\AbstractTestPipeline;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Discovery\AnotherPipeline;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Discovery\ConcretePipeline;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Discovery\Nested\DeepPipeline;
use WizcodePl\LunarProductNormalizer\Tests\Fixtures\Discovery\NotAPipeline;

class PipelineDiscoveryTest extends TestCase
{
    private const FIXTURES_DIR = __DIR__.'/Fixtures/Discovery';

    private const FIXTURES_NS = 'WizcodePl\\LunarProductNormalizer\\Tests\\Fixtures\\Discovery';

    public function test_discovers_concrete_pipelines_including_nested(): void
    {
        $found = PipelineDiscovery::discover(self::FIXTURES_DIR, self::FIXTURES_NS);

        $this->assertContains(ConcretePipeline::class, $found);
        $this->assertContains(AnotherPipeline::class, $found);
        $this->assertContains(DeepPipeline::class, $found);
    }

    public function test_skips_abstract_pipeline(): void
    {
        $found = PipelineDiscovery::discover(self::FIXTURES_DIR, self::FIXTURES_NS);

        $this->assertNotContains(AbstractTestPipeline::class, $found);
    }

    public function test_skips_class_that_does_not_implement_contract(): void
    {
        $found = PipelineDiscovery::discover(self::FIXTURES_DIR, self::FIXTURES_NS);

        $this->assertNotContains(NotAPipeline::class, $found);
    }

    public function test_returns_empty_for_nonexistent_directory(): void
    {
        $found = PipelineDiscovery::discover('/nonexistent/path/'.uniqid(), 'Foo\\Bar');

        $this->assertSame([], $found);
    }

    public function test_returns_sorted_results(): void
    {
        $found = PipelineDiscovery::discover(self::FIXTURES_DIR, self::FIXTURES_NS);
        $sorted = $found;
        sort($sorted);

        $this->assertSame($sorted, $found, 'discover() musi zwracać posortowaną listę dla deterministycznego output');
    }

    public function test_handles_trailing_slashes_in_arguments(): void
    {
        $found = PipelineDiscovery::discover(self::FIXTURES_DIR.'/', self::FIXTURES_NS.'\\');

        $this->assertContains(ConcretePipeline::class, $found);
    }
}
