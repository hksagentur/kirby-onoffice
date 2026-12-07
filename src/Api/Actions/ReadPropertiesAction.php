<?php

namespace Hks\OnOffice\Api\Actions;

use Hks\OnOffice\Api\Action;
use Hks\OnOffice\Api\Concerns\HasFields;
use Hks\OnOffice\Api\Concerns\HasFilters;
use Hks\OnOffice\Api\Concerns\HasPagination;
use Hks\OnOffice\Api\Response;
use Hks\OnOffice\Data\Property;
use Hks\OnOffice\Data\PropertyCollection;

class ReadPropertiesAction extends Action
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

    public function createFromResponse(Response $response): PropertyCollection
    {
        return new PropertyCollection(array_map(
            callback: fn (array $record) => Property::fromArray($record['elements']),
            array: $response->records(),
        ));
    }
}
