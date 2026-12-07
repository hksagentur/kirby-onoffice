<?php

namespace Hks\OnOffice\Data;

readonly class Address extends DataObject
{
    public function __construct(
        public string $streetAddress,
        public string $postalCode,
        public string $locality,
    ) {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            streetAddress: implode(' ', array_filter([
                $data['strasse'] ?? null,
                $data['hausnummer'] ?? null,
            ])),
            postalCode: $data['plz'] ?? '',
            locality: $data['ort'] ?? '',
        );
    }

    public function toArray(): array
    {
        return [
            'streetAddress' => $this->streetAddress,
            'postalCode' => $this->postalCode,
            'locality' => $this->locality,
        ];
    }
}
