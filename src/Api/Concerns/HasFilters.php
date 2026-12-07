<?php

namespace Hks\OnOffice\Api\Concerns;

trait HasFilters
{
    protected array $filters = [];

    public function where(string $field, string $operator, mixed $value): static
    {
        $this->filters[$field][] = ['op' => $operator, 'val' => $value];

        return $this;
    }

    public function filters(): array
    {
        return $this->filters ? ['filter' => $this->filters] : [];
    }
}
