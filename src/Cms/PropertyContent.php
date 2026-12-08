<?php

namespace Hks\OnOffice\Cms;

use Kirby\Content\Content;

class PropertyContent extends Content
{
    /** @var array<string, PropertyField> */
    protected array $fields = [];

    /**
     * @return array<string, PropertyField>
     */
    public function fields(): array
    {
        return parent::fields();
    }

    /**
     * @return PropertyField|array<string, PropertyField>
     */
    public function get(?string $key = null): PropertyField|array
    {
        if ($key === null) {
            return $this->fields();
        }

        $key = strtolower($key);

        return $this->fields[$key] ??= new PropertyField(
            parent: $this->parent,
            key: $key,
            value: $this->data()[$key] ?? null,
        );
    }
}
