<?php

namespace Hks\OnOffice\Api\Concerns;

use Kirby\Cms\App;

trait HasFields
{
    protected array $fields = [];

    public function with(array $fields): static
    {
        $this->fields = [
            ...$this->fields,
            ...$fields,
        ];

        return $this;
    }

    public function fields(): array
    {
        return [
            ...$this->fieldsFromConfig(),
            ...$this->fields,
        ];
    }

    public function fieldsFromConfig(): array
    {
        return App::instance()->option('hksagentur.onoffice.api.fields.' . static::inferResourceType(), []);
    }
}
