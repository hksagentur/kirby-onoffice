<?php

namespace Hks\OnOffice\Data;

use Hks\OnOffice\Toolkit\Arrayable;
use Hks\OnOffice\Toolkit\Jsonable;
use JsonSerializable;

abstract readonly class DataObject implements Arrayable, Jsonable, JsonSerializable
{
    abstract public static function fromArray(array $data): static;

    public function toJson(int $options = 0): string
    {
        return json_encode($this->jsonSerialize(), $options);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __call(string $method, array $arguments = []): mixed
    {
        return isset($this->$method) ? $this->$method : null;
    }

    public function __debugInfo(): array
    {
        return $this->toArray();
    }
}
