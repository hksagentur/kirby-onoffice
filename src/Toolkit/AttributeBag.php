<?php

namespace Hks\OnOffice\Toolkit;

use ArrayAccess;
use JsonSerializable;

class AttributeBag implements Arrayable, ArrayAccess, Jsonable, JsonSerializable
{
    public function __construct(
        protected array $data = [],
    ) {
    }

    public static function fromArray(array $data): static
    {
        return new static($data);
    }

    public function exists(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function filled(string $key): bool
    {
        return ! empty($this->data[$key]);
    }

    public function missing(string $key): bool
    {
        return ! $this->filled($key);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        return (string) $this->get($key, $default);
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function float(string $key, float $default = 0.0): float
    {
        return (float) $this->get($key, $default);
    }

    public function bool(string $key, bool $default = false): bool
    {
        return (bool) $this->get($key, $default);
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function toJson(int $options = 0): string
    {
        return json_encode($this->jsonSerialize(), $options);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function offsetExists(mixed $offset): bool
    {
        return $this->exists((string) $offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->get((string) $offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (is_null($offset)) {
            $this->data[] = $value;
        } else {
            $this->data[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->data[$offset]);
    }

    public function __isset(string $key): bool
    {
        return $this->exists($key);
    }

    public function __get(string $key): mixed
    {
        return $this->get($key);
    }

    public function __call(string $name, array $arguments = [])
    {
        return $this->get($name, ...$arguments);
    }

    public function __debugInfo(): array
    {
        return $this->toArray();
    }
}
