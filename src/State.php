<?php

declare(strict_types=1);

namespace WizcodePl\LunarSupplierNormalizer;

use WizcodePl\LunarSupplierNormalizer\Exceptions\StageFailureException;

class State
{
    /** @param array<string, mixed> $data */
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

    /** @param array<string, mixed> $context */
    public function fail(string $message, array $context = []): never
    {
        throw new StageFailureException($message, $context);
    }

    /** @return array<int, string> */
    public function keys(): array
    {
        return array_keys($this->data);
    }
}
