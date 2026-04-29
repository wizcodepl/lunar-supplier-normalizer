<?php

declare(strict_types=1);

namespace WizcodePl\LunarProductNormalizer;

/**
 * Mutable bag passed between stages of a pipeline run. Stages read their inputs
 * from the bag, write outputs back, and may call stop() to short-circuit the
 * remaining stages without raising an exception (e.g. validation skip).
 */
class State
{
    private bool $stopped = false;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private array $data = []) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function stop(): void
    {
        $this->stopped = true;
    }

    public function isStopped(): bool
    {
        return $this->stopped;
    }

    /**
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_keys($this->data);
    }
}
