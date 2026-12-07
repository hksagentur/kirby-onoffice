<?php

namespace Hks\OnOffice\Data;

use Closure;
use Kirby\Toolkit\Collection;

/**
 * @extends Collection<PropertyImage>
 */
class PropertyImageCollection extends Collection
{
    public function findByType(string|PropertyImageType $type): ?PropertyImage
    {
        return $this->filterByType($type)->first();
    }

    public function filterByType(string|PropertyImageType $type): static
    {
        return $this->filter(fn (PropertyImage $image) => $image->type() === PropertyImageType::of($type));
    }

    public function sortByPosition(): static
    {
        return $this->sortBy('position', 'asc', SORT_NUMERIC);
    }

    public function toArray(?Closure $map = null): array
    {
        return parent::toArray($map ?? fn (PropertyImage $file) => $file->toArray());
    }
}
