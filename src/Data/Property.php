<?php

namespace Hks\OnOffice\Data;

use Hks\OnOffice\Cms\PropertiesPage;
use Hks\OnOffice\Cms\PropertyPage;
use Hks\OnOffice\Toolkit\AttributeBag;
use Kirby\Toolkit\A;
use Kirby\Toolkit\Date;
use Kirby\Toolkit\Str;

readonly class Property extends DataObject
{
    public function __construct(
        public ?int $id = null,
        public ?string $objectNumber = null,
        public ?PropertyStatus $status = null,
        public ?string $title = null,
        public ?string $usageType = null,
        public ?string $kind = null,
        public ?string $description = null,
        public ?Address $address = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?Date $created = null,
        public ?Date $updated = null,
        public AttributeBag $extraFields = new AttributeBag(),
    ) {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            id: isset($data['Id']) ? (int) $data['Id'] : null,
            objectNumber: $data['objektnr_extern'] ?? null,
            title: $data['objekttitel'] ?? null,
            status: Str::toType($data['veroeffentlichen'] ?? '0', 'bool')
                ? PropertyStatus::tryFrom((int) ($data['status'] ?? 0))
                : PropertyStatus::Pending,
            usageType: $data['objekttyp'] ?? null,
            kind: $data['objektart'] ?? null,
            description: $data['objektbeschreibung'] ?? null,
            created: Date::optional($data['erstellt_am'] ?? null),
            updated: Date::optional($data['geaendert_am'] ?? null),
            address: Address::fromArray($data),
            latitude: isset($data['breitengrad']) ? (float) $data['breitengrad'] : null,
            longitude: isset($data['laengengrad']) ? (float) $data['laengengrad'] : null,
            extraFields: AttributeBag::fromArray(array_map(static::normalizeExtraField(...), A::without($data, [
                'Id',
                'objektnr_extern',
                'status',
                'veroeffentlichen',
                'objekttitel',
                'objekttyp',
                'objektart',
                'objektbeschreibung',
                'erstellt_am',
                'geaendert_am',
                'strasse',
                'hausnummer',
                'plz',
                'ort',
                'breitengrad',
                'laengengrad',
            ]))),
        );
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

    public function uuid(): string
    {
        return 'onoffice-property-' . $this->id;
    }

    public function slug(string $separator = '-'): string
    {
        return Str::slug(A::join([
            $this->title,
            $this->objectNumber ?? $this->id,
        ], $separator), $separator);
    }

    public function toArray(): array
    {
        return [
            'onOfficeId' => $this->id,
            'objectNumber' => $this->objectNumber,
            'status' => $this->status?->value,
            'title' => $this->title,
            'usageType' => $this->usageType,
            'kind' => $this->kind,
            'description' => $this->description,
            'streetAddress' => $this->address?->streetAddress,
            'postalCode' => $this->address?->postalCode,
            'locality' => $this->address?->locality,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'created' => $this->created?->format(Date::ATOM),
            'updated' => $this->updated?->format(Date::ATOM),
        ];
    }

    public function toPage(?PropertiesPage $parent = null): PropertyPage
    {
        return new PropertyPage([
            'template' => 'onoffice-property',
            'model' => 'onoffice-property',
            'site' => $parent?->site(),
            'parent' => $parent,
            'slug' => $this->slug(),
            'num' => $this->created?->format('Ymd'),
            'isDraft' => ! $this->isActive(),
            'content' => [
                'uuid' => $this->uuid(),
                ...$this->toArray(),
            ],
        ]);
    }

    protected static function normalizeExtraField(mixed $value): mixed
    {
        return match (true) {
            is_int($value), is_float($value) => $value == 0 ? null : $value,
            is_string($value) => preg_match('/^0+(\.0+)?$/', $value) === 1 ? null : $value,
            default => $value,
        };
    }
}
