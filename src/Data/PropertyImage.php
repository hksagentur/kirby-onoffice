<?php

namespace Hks\OnOffice\Data;

use Hks\OnOffice\Cms\PropertyImage as PropertyImageFile;
use Hks\OnOffice\Cms\PropertyPage;
use Kirby\Filesystem\F;
use Kirby\Toolkit\Date;

readonly class PropertyImage extends DataObject
{
    public function __construct(
        public int $id,
        public ?PropertyImageType $type,
        public string $url,
        public string $name,
        public ?int $position = null,
        public ?Date $modified = null,
    ) {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            id: (int) $data['id'],
            type: isset($data['type']) ? PropertyImageType::tryFrom($data['type']) : null,
            url: urldecode($data['url']),
            name: $data['title'],
            position: isset($data['position']) ? (int) $data['position'] : null,
            modified: isset($data['modified']) ? new Date((int) $data['modified']) : null,
        );
    }

    public function uuid(): string
    {
        return 'onoffice-image-' . $this->id;
    }

    public function url(): string
    {
        return $this->url;
    }

    public function path(): string
    {
        return ImageUrl::of($this)->path();
    }

    public function width(): ?int
    {
        return ImageUrl::of($this)->width();
    }

    public function height(): ?int
    {
        return ImageUrl::of($this)->height();
    }

    public function size(): ?string
    {
        return ImageUrl::of($this)->size();
    }

    public function name(): string
    {
        return F::name($this->path());
    }

    public function filename(): string
    {
        return F::filename($this->path());
    }

    public function extension(): string
    {
        return F::extension($this->path());
    }

    public function mimeType(): string
    {
        return F::extensionToMime($this->extension());
    }

    public function toArray(): array
    {
        return [
            'propertyImageId' => $this->id,
            'propertyImageType' => $this->type?->value,
            'propertyImageUrl' => $this->url,
            'propertyImageName' => $this->name,
            'propertyImagePosition' => $this->position,
            'propertyImageModified' => $this->modified?->format(Date::ATOM),
        ];
    }

    public function toFile(?PropertyPage $parent = null): PropertyImageFile
    {
        return new PropertyImageFile([
            'template' => 'onoffice-property-image',
            'filename' => $this->filename(),
            'url' => $this->url(),
            'parent' => $parent,
            'modified' => $this->modified?->getTimestamp(),
            'content' => [
                'uuid' => $this->uuid(),
                ...$this->toArray(),
            ],
        ]);
    }
}
