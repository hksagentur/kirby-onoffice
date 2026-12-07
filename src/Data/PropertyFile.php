<?php

namespace Hks\OnOffice\Data;

use Hks\OnOffice\Cms\PropertyFile as PropertyFileFile;
use Hks\OnOffice\Cms\PropertyPage;
use Kirby\Cms\Url;
use Kirby\Filesystem\F;
use Kirby\Http\Response;
use Kirby\Toolkit\Date;

readonly class PropertyFile extends DataObject
{
    public function __construct(
        public int $id,
        public ?PropertyFileType $type,
        public string $title,
        public string $filename,
        public int $filesize,
        public ?string $content = null,
        public ?int $position = null,
        public ?Date $modified = null,
    ) {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            id: (int) $data['id'],
            type: isset($data['type']) ? PropertyFileType::tryFrom($data['type']) : null,
            title: $data['title'],
            filename: (string) ($data['fileName'] ?? $data['filename']),
            filesize: (int) ($data['fileSize'] ?? $data['filesize']),
            content: $data['content'] ?? null,
            position: isset($data['position']) ? (int) $data['position'] : null,
            modified: isset($data['modified']) ? new Date((int) $data['modified']) : null,
        );
    }

    public function isImage(): bool
    {
        return (bool) $this->type?->isImage();
    }

    public function isDocument(): bool
    {
        return (bool) $this->type?->isDocument();
    }

    public function uuid(): string
    {
        return 'onoffice-file-' . $this->id;
    }

    public function name(): string
    {
        return F::name($this->filename);
    }

    public function filename(): string
    {
        return $this->filename;
    }

    public function size(): int
    {
        return $this->filesize;
    }

    public function content(): ?string
    {
        return isset($this->content) ? base64_decode($this->content) : null;
    }

    public function extension(): string
    {
        return F::extension($this->filename);
    }

    public function mimeType(): string
    {
        return F::extensionToMime($this->extension());
    }

    public function toArray(): array
    {
        return [
            'propertyFileId' => $this->id,
            'propertyFileType' => $this->type?->value,
            'propertyFileName' => $this->filename,
            'propertyFileSize' => $this->filesize,
            'propertyFileTitle' => $this->title,
            'propertyFilePosition' => $this->position,
            'propertyFileModified' => $this->modified?->format(Date::ATOM),
        ];
    }

    public function toFile(?PropertyPage $parent = null): PropertyFileFile
    {
        return new PropertyFileFile([
            'template' => 'onoffice-property-file',
            'filename' => $this->filename(),
            'filesize' => $this->filesize,
            'url' => Url::to("onoffice/property/{$parent->onOfficeId()}/file/{$this->id}.{$this->extension()}"),
            'parent' => $parent,
            'modified' => $this->modified?->getTimestamp(),
            'content' => [
                'uuid' => $this->uuid(),
                ...$this->toArray(),
            ],
        ]);
    }

    public function toResponse(): Response
    {
        return new Response(
            body: $this->content() ?? '',
            type: $this->mimeType(),
            code: 200,
            headers: [
                'Content-Disposition' => 'attachment; filename="' . $this->filename() . '"',
                'Content-Length' => $this->size(),
            ],
        );
    }
}
