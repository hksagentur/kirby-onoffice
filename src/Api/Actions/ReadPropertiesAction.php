<?php

namespace Hks\OnOffice\Api\Actions;

use Hks\OnOffice\Api\Action;
use Hks\OnOffice\Api\Concerns\HasFields;
use Hks\OnOffice\Api\Concerns\HasFilters;
use Hks\OnOffice\Api\Concerns\HasPagination;
use Hks\OnOffice\Api\Contracts\PaginatableAction;
use Hks\OnOffice\Api\Response;
use Hks\OnOffice\Data\Property;
use Hks\OnOffice\Data\Properties;

class ReadPropertiesAction extends Action implements PaginatableAction
{
    use HasFields;
    use HasFilters;
    use HasPagination;

    public function parameters(): array
    {
        return [
            'data' => $this->fields(),
            ...$this->filters(),
            ...$this->pagination(),
        ];
    }

    public function createFromResponse(Response $response): Properties
    {
        return new Properties(array_map(
            callback: fn (array $record) => Property::fromArray($record['elements']),
            array: $response->records(),
        ));
    }
}
