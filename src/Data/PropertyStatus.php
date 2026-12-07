<?php

namespace Hks\OnOffice\Data;

enum PropertyStatus: int
{
    case Archived = 0;
    case Active = 1;
    case Pending = 2;

    public static function of(int|self $value): ?self
    {
        return $value instanceof self ? $value : self::tryFrom($value);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function value(): int
    {
        return $this->value;
    }
}
