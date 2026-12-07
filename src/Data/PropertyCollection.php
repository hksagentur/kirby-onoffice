<?php

namespace Hks\OnOffice\Data;

use Closure;
use Kirby\Toolkit\Collection;

/**
 * @extends Collection<Property>
 */
class PropertyCollection extends Collection
{
    public function archived(): static
    {
        return $this->filter(fn (Property $property) => $property->isArchived());
    }

    public function pending(): static
    {
        return $this->filter(fn (Property $property) => $property->isPending());
    }

    public function active(): static
    {
        return $this->filter(fn (Property $property) => $property->isActive());
    }

    public function toArray(?Closure $map = null): array
    {
        return parent::toArray($map ?? fn (Property $property) => $property->toArray());
    }
}
