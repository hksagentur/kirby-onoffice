<?php

namespace Hks\OnOffice\Cms;

use Closure;
use Hks\OnOffice\Image\VirtualImage;
use Kirby\Cms\FileVersion;
use Kirby\Image\Dimensions;

class VirtualFileVersion extends FileVersion
{
    protected Dimensions|Closure|null $dimensions = null;

    public function __construct(array $props)
    {
        parent::__construct($props);

        $this->asset ??= $this->assetFactory();

        $this->setDimensions($props['dimensions'] ?? null);
    }

    public function exists(): bool
    {
        return true;
    }

    public function save(): static
    {
        return $this;
    }

    public function dimensions(): Dimensions
    {
        return $this->dimensions = match (true) {
            $this->dimensions instanceof Closure => ($this->dimensions)($this),
            $this->dimensions instanceof Dimensions => $this->dimensions,
            default => new Dimensions(0, 0),
        };
    }

    protected function assetFactory(array|string $props = []): VirtualImage
    {
        if (is_string($props)) {
            $props = ['root' => $props];
        }

        return new VirtualImage([
            ...$props,
            'model' => $props['model'] ?? $this,
        ]);
    }

    protected function setDimensions(Dimensions|Closure|null $dimensions = null): static
    {
        $this->dimensions = $dimensions;

        return $this;
    }
}
