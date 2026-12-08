<?php

namespace Hks\OnOffice\Api;

use Generator;
use Hks\OnOffice\Api\Contracts\PaginatableAction;
use IteratorAggregate;

/**
 * @implements IteratorAggregate<int, Response>
 */
class Paginator implements IteratorAggregate
{
    protected int $page = 0;

    public function __construct(
        protected Client $client,
        protected PaginatableAction $action,
        protected int $perPage = PaginatableAction::MAX_LIMIT,
    ) {
        $this->perPage = min($perPage, PaginatableAction::MAX_LIMIT);
    }

    /** @return Generator<int, Response> */
    public function getIterator(): Generator
    {
        $this->page = 0;

        do {
            $response = $this->client->send(
                $this->applyPagination(clone $this->action)
            );

            yield $response;

            $this->page++;
        } while (! $this->isLastPage($response));
    }

    protected function isLastPage(Response $response): bool
    {
        return $this->page * $this->perPage >= $response->total();
    }

    protected function applyPagination(PaginatableAction $action): PaginatableAction
    {
        return $action
            ->offset($this->page * $this->perPage)
            ->limit($this->perPage);
    }
}
