<?php

namespace Hks\OnOffice\Data;

use Closure;
use Kirby\Toolkit\Collection;

/**
 * @extends Collection<PropertyFile>
 */
class PropertyFiles extends Collection
{
    public function published(): static
    {
        return $this->filter(fn (PropertyFile $file) => $file->isPublished());
    }

    public function documents(): static
    {
        return $this->filter(fn (PropertyFile $file) => $file->isDocument());
    }

    public function images(): static
    {
        return $this->filter(fn (PropertyFile $file) => $file->isImage());
    }

    public function findByType(string|PropertyFileType $type): ?PropertyFile
    {
        return $this->filterByType($type)->first();
    }

    public function filterByType(string|PropertyFileType $type): static
    {
        return $this->filter(fn (PropertyFile $file) => $file->type() === PropertyFileType::of($type));
    }

    public function sortByPosition(): static
    {
        return $this->sortBy('position', 'asc', SORT_NUMERIC);
    }

    public function toArray(?Closure $map = null): array
    {
        return parent::toArray($map ?? fn (PropertyFile $file) => $file->toArray());
    }
}
