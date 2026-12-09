<?php

namespace Hks\OnOffice\Cms;

use Closure;
use Hks\OnOffice\Api\Actions\GetPropertyFilesAction;
use Hks\OnOffice\Api\Actions\GetPropertyImagesAction;
use Hks\OnOffice\Api\Actions\ReadPropertyAction;
use Hks\OnOffice\Api\Client;
use Hks\OnOffice\Data\FieldDefinition;
use Hks\OnOffice\Data\FieldDefinitions;
use Hks\OnOffice\Data\Property;
use Hks\OnOffice\Data\PropertyFile as PropertyFileData;
use Hks\OnOffice\Data\PropertyFileType;
use Hks\OnOffice\Data\PropertyFiles;
use Hks\OnOffice\Data\PropertyImage as PropertyImageData;
use Hks\OnOffice\Data\PropertyImages;
use Hks\OnOffice\Data\PropertyImageType;
use Hks\OnOffice\Cms\Contracts\Formatter;
use Kirby\Cms\File;
use Kirby\Cms\Files;
use Kirby\Content\Field;
use Kirby\Toolkit\Collection;

class PropertyPage extends VirtualPage
{
    protected ?Files $documents = null;

    protected ?Files $images = null;
    protected ?Files $coverImages = null;

    public function __construct(array $props)
    {
        parent::__construct($props);

        $this->setImages($props['images'] ?? null);
    }

    public function client(): Client
    {
        return $this->parent()->client();
    }

    public function hasFieldDefinitions(): bool
    {
        return $this->fieldDefinitions()->isNotEmpty();
    }

    public function fieldDefinitions(): FieldDefinitions
    {
        return $this->parent()->fieldDefinitions();
    }

    public function hasFieldDefinition(string $key): bool
    {
        return $this->fieldDefinition($key) !== null;
    }

    public function fieldDefinition(string $key): ?FieldDefinition
    {
        return $this->fieldDefinitions()->get($key);
    }

    public function hasFieldFormatters(): bool
    {
        return ! empty($this->fieldFormatters());
    }

    /**
     * @return array<string, class-string<Formatter>|Formatter|Closure(PropertyField): ?string>
     */
    public function fieldFormatters(): array
    {
        return [];
    }

    public function onOfficeId(): int
    {
        return $this->content()->get('id')->toInt();
    }

    public function onOfficeTitle(): Field
    {
        return $this->content()->get('objekttitel');
    }

    public function title(): Field
    {
        return $this->onOfficeTitle()->or($this->slug());
    }

    public function coverImages(): Files
    {
        return $this->coverImages ??= $this->images()->filterBy('propertyImageType', PropertyImageType::TitleImage->value());
    }

    public function coverImage(): ?File
    {
        return $this->coverImages()->first();
    }

    /** @return Files<PropertyImage> */
    public function images(): Files
    {
        return $this->images ??= $this->newFiles(
            $this->fetchImages()->map(fn (PropertyImageData $image) => $image->toFile(['parent' => $this]))
        );
    }

    public function documents(): Files
    {
        return $this->documents ??= $this->newFiles(
            $this->fetchFiles()->published()->documents()->map(
                fn (PropertyFileData $file) => $file->toFile(['parent' => $this])
            )->sortByPosition(),
        );
    }

    public function expose(): ?File
    {
        return $this->documents()->findBy('propertyFileType', PropertyFileType::Expose->value());
    }

    public function files(): Files
    {
        return $this->files ??= $this->newFiles([
            ...$this->images(),
            ...$this->documents(),
        ]);
    }

    public function content(?string $languageCode = null): PropertyContent
    {
        return new PropertyContent(
            data: parent::content($languageCode)->data(),
            parent: $this,
            normalize: false,
        );
    }

    public function fetch(array $options = []): Property
    {
        return $this->client()->send(
            (new ReadPropertyAction($this->onOfficeId()))
                ->with($this->parent()->requestedFields())
        )->dto();
    }

    public function fetchFiles(array $options = []): PropertyFiles
    {
        return $this->client()->send(
            new GetPropertyFilesAction($this->onOfficeId(), $options['file'] ?? null)
        )->dto();
    }

    public function fetchImages(array $options = []): PropertyImages
    {
        /** @var Collection<PropertyImages> */
        $images = $this->client()->send(
            (new GetPropertyImagesAction($this->onOfficeId()))
                ->only($options['categories'] ?? ['*'])
        )->dto();

        return $images->get($this->onOfficeId()) ?? new PropertyImages();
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

    protected function setFiles(?array $files = null): static
    {
        if ($files !== null) {
            $this->files = $this->newFiles(array_map($this->newFile(...), $files));
        }

        return $this;
    }

    protected function setImages(?PropertyImages $images = null): static
    {
        if ($images !== null) {
            $this->images = $this->newFiles($images->map(fn (PropertyImageData $image) => $image->toFile(['parent' => $this])));
        }

        return $this;
    }
}
