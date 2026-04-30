<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LunarSupplierNormalizer\Exceptions\StageFailureException;
use WizcodePl\LunarSupplierNormalizer\State;

class StateTest extends TestCase
{
    public function test_get_returns_default_when_key_missing(): void
    {
        $state = new State;

        $this->assertNull($state->get('missing'));
        $this->assertSame('fallback', $state->get('missing', 'fallback'));
    }

    public function test_set_stores_value(): void
    {
        $state = new State;
        $state->set('foo', 'bar');

        $this->assertSame('bar', $state->get('foo'));
    }

    public function test_has_reflects_presence_even_for_null_values(): void
    {
        $state = new State;
        $this->assertFalse($state->has('foo'));

        $state->set('foo', null);
        $this->assertTrue($state->has('foo'), 'has() must return true even when the stored value is null');

        $state->set('bar', 'x');
        $this->assertTrue($state->has('bar'));
    }

    public function test_constructor_seeds_initial_data(): void
    {
        $state = new State(['rawData' => ['Id' => 1], 'productType' => 'mtb']);

        $this->assertSame(['Id' => 1], $state->get('rawData'));
        $this->assertSame('mtb', $state->get('productType'));
    }

    public function test_fail_throws_stage_failure_exception_with_message_and_empty_context(): void
    {
        $state = new State;

        try {
            $state->fail('something went wrong');
            $this->fail('Expected StageFailureException was not thrown');
        } catch (StageFailureException $e) {
            $this->assertSame('something went wrong', $e->getMessage());
            $this->assertSame([], $e->context);
        }
    }

    public function test_fail_carries_context_array(): void
    {
        $state = new State;

        try {
            $state->fail('boom', ['sku' => 'ABC123', 'value' => 'foo']);
            $this->fail('Expected StageFailureException was not thrown');
        } catch (StageFailureException $e) {
            $this->assertSame(['sku' => 'ABC123', 'value' => 'foo'], $e->context);
        }
    }

    public function test_keys_returns_set_keys_in_order(): void
    {
        $state = new State(['a' => 1]);
        $state->set('b', 2);

        $this->assertSame(['a', 'b'], $state->keys());
    }
}
