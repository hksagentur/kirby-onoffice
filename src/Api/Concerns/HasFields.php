<?php

namespace Hks\OnOffice\Api\Concerns;

trait HasFields
{
    protected array $fields = [];

    public function with(array $fields): static
    {
        $this->fields = array_values(array_unique([
            ...$this->fields,
            ...$fields,
        ]));

        return $this;
    }

    public function fields(): array
    {
        return $this->fields;
    }
}
