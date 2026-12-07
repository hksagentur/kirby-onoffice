<?php

namespace Hks\OnOffice\Cms\Concerns;

use Hks\OnOffice\Http\RemoteImage;
use Kirby\Cache\Cache;
use Kirby\Cms\File;
use Kirby\Cms\FileVersion;
use Kirby\Filesystem\Asset;
use Kirby\Image\Dimensions;

trait IsVirtualImage
{
    protected ?Dimensions $dimensions = null;

    public function __construct(array $props)
    {
        if (isset($props['width'], $props['height'])) {
            $this->setDimensions(new Dimensions($props['width'], $props['height']));
        }

        parent::__construct($props);
    }

    public function originalUrl(): string
    {
        return $this->url();
    }

    public function hasDimensions(): bool
    {
        return $this->dimensions !== null;
    }

    public function dimensions(): Dimensions
    {
        return $this->dimensions ??= $this->fetchDimensions();
    }

    public function setDimensions(Dimensions $dimensions): static
    {
        $this->dimensions = $dimensions;

        return $this;
    }

    public function width(): int
    {
        return $this->dimensions()->width();
    }

    public function height(): int
    {
        return $this->dimensions()->height();
    }

    public function ratio(): float
    {
        return $this->dimensions()->ratio();
    }

    public function orientation(): string|false
    {
        return $this->dimensions()->orientation();
    }

    public function thumb(array|string|null $options = null): FileVersion|File|Asset
    {
        return $this;
    }

    protected function fetchDimensions(): Dimensions
    {
        $this->restoreCachedDimensions();

        if (! $this->hasDimensions()) {
            $this->probeDimensions();
        }

        return $this->dimensions;
    }

    protected function probeDimensions(): static
    {
        return $this->setDimensions(
            RemoteImage::get($this->originalUrl())->dimensions()
        )->cacheDimensions();
    }

    protected function dimensionsCache(): Cache
    {
        return $this->kirby()->cache('hksagentur.onoffice.images');
    }

    protected function dimensionsCacheKey(): string
    {
        return 'size-' . md5($this->originalUrl());
    }

    protected function cacheDimensions(): static
    {
        if ($this->dimensions === null || $this->dimensions->width === 0) {
            return $this;
        }

        $this->dimensionsCache()->set($this->dimensionsCacheKey(), [
            'width' => $this->dimensions->width,
            'height' => $this->dimensions->height,
        ]);

        return $this;
    }

    protected function restoreCachedDimensions(): void
    {
        $size = $this->dimensionsCache()->get($this->dimensionsCacheKey());

        if (is_array($size)) {
            $this->setDimensions(new Dimensions($size['width'], $size['height']));
        }
    }

    protected function normalizeThumbOptions(string|array|null $options = null): array
    {
        if (empty($options)) {
            $options = $this->kirby()->option('thumbs.presets.default');
        } elseif (is_string($options)) {
            $options = $this->kirby()->option('thumbs.presets.' . $options);
        }

        return is_array($options) ? $options : [];
    }
}
