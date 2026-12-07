<?php

namespace Hks\OnOffice\Cms;

use Hks\OnOffice\Cms\Concerns\IsVirtualImage;
use Hks\OnOffice\Data\ImageUrl;
use Hks\OnOffice\Http\RemoteImage;
use Kirby\Cms\File;
use Kirby\Cms\Files;
use Kirby\Cms\FileVersion;
use Kirby\Filesystem\Asset;

class PropertyImage extends PropertyFile
{
    use IsVirtualImage;

    public function root(): ?string
    {
        return ImageUrl::of($this)->path();
    }

    public function originalUrl(): string
    {
        return ImageUrl::of($this)->unscaled()->toString();
    }

    public function thumb(array|string|null $options = null): FileVersion|File|Asset
    {
        $options = $this->normalizeThumbOptions($options);

        $width = (int) ($options['width'] ?? 0);
        $height = (int) ($options['height'] ?? 0);

        $crop = ! empty($options['crop'] ?? false);

        [$width, $height] = match (true) {
            $width > 0 && $height > 0 && ! $crop => [$width, $height],
            $width > 0 => [$width, 2 * $width],
            $height > 0 => [2 * $height, $height],
            default => [0, 0],
        };

        if ($width === 0) {
            return $this;
        }

        return new VirtualFileVersion([
            'url' => ImageUrl::of($this)->fit($width, $height)->toString(),
            'original' => $this,
            'modifications' => $options,
        ]);
    }

    /** @return Files<self> */
    protected function siblingsWithoutDimensions(): Files
    {
        $parent = $this->parent();

        $images = match (true) {
            $parent instanceof PropertyPage => $parent->images()->add($this),
            default => new Files([$this], parent: $parent),
        };

        return $images->filter(fn (self $image) => ! $image->hasDimensions());
    }

    protected function probeDimensions(): static
    {
        foreach ($this->siblingsWithoutDimensions() as $image) {
            $image->restoreCachedDimensions();
        }

        $images = $this->siblingsWithoutDimensions();

        $remoteImages = RemoteImage::getMany(
            $images->values(fn (self $image) => $image->originalUrl())
        );

        foreach ($images as $image) {
            $image->setDimensions(
                $remoteImages[$image->originalUrl()]->dimensions()
            )->cacheDimensions();
        }

        return $this;
    }
}
