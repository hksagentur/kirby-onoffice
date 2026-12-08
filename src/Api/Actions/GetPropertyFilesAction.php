<?php

namespace Hks\OnOffice\Api\Actions;

use Hks\OnOffice\Api\Action;
use Hks\OnOffice\Api\Contracts\IdentifiableAction;
use Hks\OnOffice\Api\Response;
use Hks\OnOffice\Data\PropertyFile;
use Hks\OnOffice\Data\PropertyFiles;

class GetPropertyFilesAction extends Action implements IdentifiableAction
{
    public function __construct(
        protected readonly int $property,
        protected readonly ?int $file = null,
    ) {
    }

    public function resourceId(): string
    {
        return 'estate';
    }

    public function identifier(): string
    {
        return '';
    }

    public function property(): int
    {
        return $this->property;
    }

    public function file(): ?int
    {
        return $this->file;
    }

    public function parameters(): array
    {
        return [
            'estateid' => $this->property(),
            'fileid' => $this->file(),
            'publicationstatus' => 1,
            'showispublishedonhomepage' => true,
        ];
    }

    public function createFromResponse(Response $response): PropertyFiles
    {
        return new PropertyFiles(array_map(
            callback: fn (array $item) => PropertyFile::fromArray([
                'id' => $item['id'],
                ...$item['elements'],
            ]),
            array: $response->records(),
        ));
    }
}
