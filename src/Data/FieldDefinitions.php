<?php

namespace Hks\OnOffice\Data;

use Closure;
use Kirby\Toolkit\Collection;

/**
 * @extends Collection<FieldDefinition>
 */
class FieldDefinitions extends Collection
{
    public function toArray(?Closure $map = null): array
    {
        return parent::toArray($map ?? fn (FieldDefinition $definition) => $definition->toArray());
    }
}
