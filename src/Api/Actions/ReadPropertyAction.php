<?php

namespace Hks\OnOffice\Api\Actions;

use Hks\OnOffice\Api\Action;
use Hks\OnOffice\Api\Concerns\HasFields;
use Hks\OnOffice\Api\Contracts\IdentifiableAction;
use Hks\OnOffice\Api\Response;
use Hks\OnOffice\Data\Property;
use Kirby\Toolkit\A;

class ReadPropertyAction extends Action implements IdentifiableAction
{
    use HasFields;

    public function __construct(
        protected readonly string $id,
    ) {
    }

    public function resourceId(): string
    {
        return $this->id;
    }

    public function identifier(): string
    {
        return '';
    }

    public function parameters(): array
    {
        return [
            'data' => $this->fields(),
        ];
    }

    public function createFromResponse(Response $response): Property
    {
        return Property::fromArray(A::get($response->record(), 'elements', []));
    }
}
