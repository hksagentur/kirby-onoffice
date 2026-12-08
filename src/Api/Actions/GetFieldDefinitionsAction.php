<?php

namespace Hks\OnOffice\Api\Actions;

use Hks\OnOffice\Api\Action;
use Hks\OnOffice\Api\Response;
use Hks\OnOffice\Data\FieldDefinition;
use Hks\OnOffice\Data\FieldDefinitions;

class GetFieldDefinitionsAction extends Action
{
    /**
     * @param string $language
     */
    public function __construct(
        protected readonly string $module = 'estate',
        protected readonly string $language = 'DEU',
    ) {
    }

    public function parameters(): array
    {
        return [
            'labels' => true,
            'language' => $this->language,
            'modules' => [$this->module],
        ];
    }

    public function createFromResponse(Response $response): FieldDefinitions
    {
        $definitions = [];

        foreach ($response->record()['elements'] ?? [] as $key => $field) {
            if (is_array($field)) {
                $definitions[$key] = FieldDefinition::fromArray(['key' => $key, ...$field]);
            }
        }

        return new FieldDefinitions($definitions);
    }
}
