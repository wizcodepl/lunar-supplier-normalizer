<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer\Tests;

use PHPUnit\Framework\TestCase;
use WizcodePl\LunarProductNormalizer\State;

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
        $this->assertTrue($state->has('foo'), 'has() musi zwracać true nawet gdy wartość to null');

        $state->set('bar', 'x');
        $this->assertTrue($state->has('bar'));
    }

    public function test_constructor_seeds_initial_data(): void
    {
        $state = new State(['rawData' => ['Id' => 1], 'productType' => 'mtb']);

        $this->assertSame(['Id' => 1], $state->get('rawData'));
        $this->assertSame('mtb', $state->get('productType'));
    }

    public function test_stop_flips_is_stopped(): void
    {
        $state = new State;

        $this->assertFalse($state->isStopped());
        $state->stop();
        $this->assertTrue($state->isStopped());
    }

    public function test_keys_returns_set_keys_in_order(): void
    {
        $state = new State(['a' => 1]);
        $state->set('b', 2);

        $this->assertSame(['a', 'b'], $state->keys());
    }
}
