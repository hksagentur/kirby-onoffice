<?php

namespace Hks\OnOffice\Image;

use Kirby\Image\Dimensions;
use Kirby\Image\Image;

class VirtualImage extends Image
{
    public function __construct(
        array|string|null $props = null,
        ?string $url = null
    ) {
        parent::__construct($props, $url);

        if (is_array($props)) {
            $this->setDimensions($props['dimensions'] ?? null);
        }
    }

    public function dimensions(): Dimensions
    {
        return $this->dimensions ??= $this->model()->dimensions();
    }

    protected function setDimensions(?Dimensions $dimensions = null): static
    {
        $this->dimensions = $dimensions;

        return $this;
    }
}
