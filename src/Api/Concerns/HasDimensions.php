<?php

namespace Hks\OnOffice\Api\Concerns;

trait HasDimensions
{
    public const DEFAULT_WIDTH = 500;
    public const DEFAULT_HEIGHT = 500;

    protected int $width = self::DEFAULT_WIDTH;
    protected int $height = self::DEFAULT_HEIGHT;

    public function width(int $width): static
    {
        $this->width = $width;

        return $this;
    }

    public function height(int $height): static
    {
        $this->height = $height;

        return $this;
    }

    public function size(): string
    {
        return "{$this->width}x{$this->height}";
    }
}
