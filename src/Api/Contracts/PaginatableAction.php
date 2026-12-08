<?php

namespace Hks\OnOffice\Api\Contracts;

interface PaginatableAction extends Action
{
    public const MAX_LIMIT = 500;

    public function offset(int $offset): static;
    public function limit(int $limit): static;
}
