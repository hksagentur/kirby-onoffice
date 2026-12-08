<?php

namespace Hks\OnOffice\Data;

use Kirby\Toolkit\A;

readonly class FieldDefinition extends DataObject
{
    /**
     * @param array<string, string> $permittedValues
     */
    public function __construct(
        public string $key,
        public ?string $label = null,
        public ?string $type = null,
        public array $permittedValues = [],
    ) {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            key: $data['key'],
            label: ($data['label'] ?? '') ?: null,
            type: ($data['type'] ?? '') ?: null,
            permittedValues: A::wrap($data['permittedvalues'] ?? []),
        );
    }

    public function isBoolean(): bool
    {
        return $this->type === 'boolean';
    }

    public function isSingleSelect(): bool
    {
        return $this->type === 'singleselect';
    }

    public function isMultiSelect(): bool
    {
        return $this->type === 'multiselect';
    }

    public function hasPermittedValues(): bool
    {
        return $this->permittedValues !== [];
    }

    public function type(): ?string
    {
        return $this->type;
    }

    public function key(): string
    {
        return $this->key;
    }

    public function label(): ?string
    {
        return $this->label;
    }

    public function permittedValues(): array
    {
        return $this->permittedValues;
    }

    public function permittedValue(string $key): ?string
    {
        return $this->permittedValues[$key] ?? null;
    }

    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'permittedValues' => $this->permittedValues,
        ];
    }
}
