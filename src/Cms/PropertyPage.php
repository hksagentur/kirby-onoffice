<?php

namespace Hks\OnOffice\Cms;

use Hks\OnOffice\Api\Actions\GetPropertyFilesAction;
use Hks\OnOffice\Api\Actions\GetPropertyImagesAction;
use Hks\OnOffice\Api\Actions\ReadPropertyAction;
use Hks\OnOffice\Api\Client;
use Hks\OnOffice\Data\Property;
use Hks\OnOffice\Data\PropertyFile as PropertyFileData;
use Hks\OnOffice\Data\PropertyFileCollection;
use Hks\OnOffice\Data\PropertyImage as PropertyImageData;
use Hks\OnOffice\Data\PropertyImageCollection;
use Hks\OnOffice\Data\PropertyImageType;
use Hks\OnOffice\Data\PropertyMarketingStatus;
use Kirby\Cms\File;
use Kirby\Cms\Files;
use Kirby\Content\Field;
use Kirby\Toolkit\Collection;
use Kirby\Toolkit\Date;

class PropertyPage extends VirtualPage
{
    protected ?Property $resource = null;

    protected ?Files $documents = null;
    protected ?Files $images = null;

    protected ?Files $coverImages = null;

    public function marketingStatus(): PropertyMarketingStatus
    {
        return match (true) {
            $this->data('verkauft')->isTrue() => PropertyMarketingStatus::Sold,
            $this->data('reserviert')->isTrue() => PropertyMarketingStatus::Reserved,
            default => PropertyMarketingStatus::Available,
        };
    }

    public function onOfficeId(): int
    {
        return $this->content()->onOfficeId()->toInt();
    }

    public function objectNumber(): string
    {
        return $this->content()->objectNumber()->value();
    }

    public function usageType(): Field
    {
        return $this->content()->usageType();
    }

    public function kind(): Field
    {
        return $this->content()->kind();
    }

    public function description(): Field
    {
        return $this->content()->description();
    }

    public function streetAddress(): Field
    {
        return $this->content()->streetAddress();
    }

    public function postalCode(): Field
    {
        return $this->content()->postalCode();
    }

    public function locality(): Field
    {
        return $this->content()->locality();
    }

    public function latitude(): float
    {
        return $this->content()->latitude()->toFloat();
    }

    public function longitude(): float
    {
        return $this->content()->longitude()->toFloat();
    }

    public function created(): ?Date
    {
        return Date::optional($this->content()->created()->value());
    }

    public function updated(): ?Date
    {
        return Date::optional($this->content()->updated()->value());
    }

    public function client(): Client
    {
        return $this->parent()->client();
    }

    public function resource(): Property
    {
        return $this->resource ??= $this->fetch();
    }

    public function coverImages(): Files
    {
        return $this->coverImages ??= $this->images()->filterBy('propertyImageType', PropertyImageType::TitleImage->value());
    }

    public function coverImage(): ?File
    {
        return $this->coverImages()->first();
    }

    public function setCoverImages(Files|PropertyImageCollection|array|null $images = null): static
    {
        $this->coverImages = match (true) {
            $images instanceof PropertyImageCollection => $this->newFiles($images->map(fn (PropertyImageData $image) => $image->toFile($this))),
            is_array($images) => $this->newFiles(array_map($this->newFile(...), $images)),
            default => $images ?? $this->coverImages,
        };

        return $this;
    }

    /** @return Files<PropertyImage> */
    public function images(): Files
    {
        return $this->images ??= $this->newFiles(
            $this->fetchImages()->map(
                fn (PropertyImageData $image) => $image->toFile($this)
            )
        );
    }

    public function setImages(?array $images = null): static
    {
        if ($images !== null) {
            $this->images = $this->newFiles(array_map($this->newFile(...), $images));
        }

        return $this;
    }

    public function documents(): Files
    {
        return $this->documents ??= $this->newFiles(match (true) {
            ! $this->kirby()->option('hksagentur.onoffice.files') => [],
            default => $this->fetchFiles()->documents()->map(
                fn (PropertyFileData $file) => $file->toFile($this)
            )->sortByPosition(),
        });
    }

    public function files(): Files
    {
        return $this->files ??= $this->newFiles([
            ...$this->images(),
            ...$this->documents(),
        ]);
    }

    public function setFiles(?array $files = null): static
    {
        if ($files !== null) {
            $this->files = $this->newFiles(array_map($this->newFile(...), $files));
        }

        return $this;
    }

    public function hasData(string $key): bool
    {
        return $this->resource()->extraFields()->filled($key);
    }

    public function data(string $key, mixed $default = null): Field
    {
        return new Field(
            parent: $this,
            key: $key,
            value: $this->resource()->extraFields()->get($key, $default),
        );
    }

    public function fetch(array $options = []): Property
    {
        return $this->client()->send(
            new ReadPropertyAction($this->onOfficeId())
        )->dto();
    }

    public function fetchFiles(array $options = []): PropertyFileCollection
    {
        return $this->client()->send(
            new GetPropertyFilesAction($this->onOfficeId(), $options['file'] ?? null)
        )->dto();
    }

    public function fetchImages(array $options = []): PropertyImageCollection
    {
        /** @var Collection<PropertyImageCollection> */
        $images = $this->client()->send(
            (new GetPropertyImagesAction($this->onOfficeId()))
                ->only($options['categories'] ?? ['*'])
        )->dto();

        return $images->get($this->onOfficeId()) ?? new PropertyImageCollection();
    }

    public function __call(string $method, array $arguments = []): mixed
    {
        // Public property access.
        if (isset($this->$method)) {
            return $this->$method;
        }

        // Custom page methods.
        if ($this->hasMethod($method)) {
            return $this->callMethod($method, $arguments);
        }

        // Extra fields from remote content.
        if ($this->hasData($method)) {
            return $this->data($method);
        }

        return $this->content()->get($method);
    }

    /** @param iterable<VirtualFile> $files */
    protected function newFiles(iterable $files = []): Files
    {
        return new Files($files, $this);
    }

    protected function newFile(array $props): VirtualFile
    {
        return match ($props['template'] ?? null) {
            'onoffice-property-image' => new PropertyImage($props),
            'onoffice-property-file' => new PropertyFile($props),
            default => new VirtualFile($props),
        };
    }
}
