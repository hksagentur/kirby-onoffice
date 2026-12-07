<?php

namespace Hks\OnOffice\Api\Concerns;

trait HasPagination
{
    public const DEFAULT_OFFSET = 0;
    public const DEFAULT_LIMIT = 20;
    public const MAX_LIMIT = 500;

    protected int $offset = self::DEFAULT_OFFSET;
    protected int $limit = self::DEFAULT_LIMIT;

    public function offset(int $offset): static
    {
        $this->offset = $offset;

        return $this;
    }

    public function limit(int $limit): static
    {
        $this->limit = $limit;

        return $this;
    }

    public function pagination(): array
    {
        return [
            'listlimit'  => $this->limit,
            'listoffset' => $this->offset,
        ];
    }
}
