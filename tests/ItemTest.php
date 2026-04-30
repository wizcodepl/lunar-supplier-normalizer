<?php

declare(strict_types=1);

namespace WizcodePl\LaravelPipe\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LaravelPipe\Exceptions\StageFailureException;
use WizcodePl\LaravelPipe\Item;

class ItemTest extends TestCase
{
    public function test_get_returns_default_when_key_missing(): void
    {
        $item = new Item;

        $this->assertNull($item->get('missing'));
        $this->assertSame('fallback', $item->get('missing', 'fallback'));
    }

    public function test_set_stores_value(): void
    {
        $item = new Item;
        $item->set('foo', 'bar');

        $this->assertSame('bar', $item->get('foo'));
    }

    public function test_has_reflects_presence_even_for_null_values(): void
    {
        $item = new Item;
        $this->assertFalse($item->has('foo'));

        $item->set('foo', null);
        $this->assertTrue($item->has('foo'), 'has() must return true even when the stored value is null');

        $item->set('bar', 'x');
        $this->assertTrue($item->has('bar'));
    }

    public function test_constructor_seeds_initial_data(): void
    {
        $item = new Item(['rawData' => ['Id' => 1], 'productType' => 'mtb']);

        $this->assertSame(['Id' => 1], $item->get('rawData'));
        $this->assertSame('mtb', $item->get('productType'));
    }

    public function test_fail_throws_stage_failure_exception_with_message_and_empty_context(): void
    {
        $item = new Item;

        try {
            $item->fail('something went wrong');
            $this->fail('Expected StageFailureException was not thrown');
        } catch (StageFailureException $e) {
            $this->assertSame('something went wrong', $e->getMessage());
            $this->assertSame([], $e->context);
        }
    }

    public function test_fail_carries_context_array(): void
    {
        $item = new Item;

        try {
            $item->fail('boom', ['sku' => 'ABC123', 'value' => 'foo']);
            $this->fail('Expected StageFailureException was not thrown');
        } catch (StageFailureException $e) {
            $this->assertSame(['sku' => 'ABC123', 'value' => 'foo'], $e->context);
        }
    }

    public function test_keys_returns_set_keys_in_order(): void
    {
        $item = new Item(['a' => 1]);
        $item->set('b', 2);

        $this->assertSame(['a', 'b'], $item->keys());
    }
}
