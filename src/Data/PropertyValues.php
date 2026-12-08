<?php

namespace Hks\OnOffice\Data;

use ArrayIterator;
use Countable;
use Hks\OnOffice\Toolkit\Arrayable;
use Hks\OnOffice\Toolkit\Jsonable;
use IteratorAggregate;
use JsonSerializable;

/**
 * @implements IteratorAggregate<string, string|int|float|array|null>
 */
class PropertyValues implements Arrayable, Countable, IteratorAggregate, Jsonable, JsonSerializable
{
    /** @var array<string, string|int|float|array|null> */
    protected array $data;

    public function __construct(array $data = [])
    {
        $this->data = array_change_key_case($data);
    }

    public static function fromArray(array $data): static
    {
        return new static(array_map(static::normalize(...), $data));
    }

    public function isEmpty(): bool
    {
        return empty($this->data);
    }

    public function isNotEmpty(): bool
    {
        return ! $this->isEmpty();
    }

    public function has(string $key): bool
    {
        return array_key_exists(strtolower($key), $this->data);
    }

    public function get(string $key): string|int|float|array|null
    {
        return $this->data[strtolower($key)] ?? null;
    }

    public function count(): int
    {
        return count($this->data);
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function toJson(int $options = 0): string
    {
        return json_encode($this, $options);
    }

    /** @return ArrayIterator<string, string|int|float|array|null> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->data);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __call(string $name, array $arguments = []): string|int|float|array|null
    {
        return $this->get($name);
    }

    public function __debugInfo(): array
    {
        return $this->toArray();
    }

    protected static function normalize(mixed $value): mixed
    {
        return match (true) {
            is_int($value) => $value == 0 ? null : $value,
            is_float($value) => $value == 0 ? null : $value,
            is_string($value) => preg_match('/^(0+(\.0+)?|0000-00-00( 00:00:00)?)$/', $value) === 1 ? null : $value,
            default => $value,
        };
    }
}
