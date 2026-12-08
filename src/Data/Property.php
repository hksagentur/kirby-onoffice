<?php

namespace Hks\OnOffice\Data;

use Hks\OnOffice\Cms\PropertyPage;
use Kirby\Cms\Page;
use Kirby\Toolkit\A;
use Kirby\Toolkit\Date;
use Kirby\Toolkit\Str;

readonly class Property extends DataObject
{
    public function __construct(
        public ?int $id = null,
        public ?string $objectNumber = null,
        public bool $published = false,
        public ?PropertyStatus $status = null,
        public PropertyValues $values = new PropertyValues(),
    ) {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            id: isset($data['Id']) ? (int) $data['Id'] : null,
            objectNumber: $data['objektnr_extern'] ?? null,
            published: Str::toType($data['veroeffentlichen'] ?? '0', 'bool'),
            status: PropertyStatus::of((int) ($data['status'] ?? 0)),
            values: PropertyValues::fromArray($data),
        );
    }

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function isArchived(): bool
    {
        return $this->status === PropertyStatus::Archived;
    }

    public function isPending(): bool
    {
        return $this->status === PropertyStatus::Pending;
    }

    public function isActive(): bool
    {
        return $this->status === PropertyStatus::Active;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function objectNumber(): ?string
    {
        return $this->objectNumber;
    }

    public function status(): ?PropertyStatus
    {
        return $this->status;
    }

    public function values(): PropertyValues
    {
        return $this->values;
    }

    public function uuid(): string
    {
        return 'onoffice-property-' . $this->id();
    }

    public function title(): ?string
    {
        return $this->values->get('objekttitel');
    }

    public function slug(string $separator = '-'): string
    {
        return Str::slug(A::join([
            $this->title(),
            $this->objectNumber() ?? $this->id(),
        ], $separator), $separator);
    }

    public function usageType(): ?string
    {
        return $this->values->get('objekttyp');
    }

    public function kind(): ?string
    {
        return $this->values->get('objektart');
    }

    public function description(): ?string
    {
        return $this->values->get('objektbeschreibung');
    }

    public function address(): Address
    {
        return Address::fromArray($this->values->toArray());
    }

    public function latitude(): ?float
    {
        $value = $this->values->get('breitengrad');

        if (! $value) {
            return null;
        }

        return (float) $value;
    }

    public function longitude(): ?float
    {
        $value = $this->values->get('laengengrad');

        if (! $value) {
            return null;
        }

        return (float) $value;
    }

    public function created(): ?Date
    {
        return Date::optional($this->values->get('erstellt_am'));
    }

    public function updated(): ?Date
    {
        return Date::optional($this->values->get('geaendert_am'));
    }

    public function field(string $key): string|int|float|array|null
    {
        return $this->values->get($key);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'objectNumber' => $this->objectNumber,
            'status' => $this->status?->value,
            'published' => $this->published,
            'values' => $this->values->toArray(),
        ];
    }

    public function toPage(array $props = []): PropertyPage
    {
        return Page::factory([
            'template' => 'onoffice-property',
            'model' => 'onoffice-property',
            'slug' => $this->slug(),
            'num' => $this->created()?->format('Ymd'),
            'isDraft' => ! ($this->isActive() && $this->isPublished()),
            'content' => [
                ...$this->values->toArray(),
                'uuid' => $this->uuid(),
            ],
            ...$props,
        ]);
    }
}
