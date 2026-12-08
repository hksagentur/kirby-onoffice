<?php

namespace Hks\OnOffice\Cms\Formatters;

use Hks\OnOffice\Cms\PropertyField;
use Hks\OnOffice\Cms\Contracts\Formatter;
use Kirby\Toolkit\A;
use Kirby\Toolkit\I18n;

class SelectFormatter implements Formatter
{
    public function isBlank(mixed $value): bool
    {
        return trim((string) $value) === '';
    }

    public function isFilled(mixed $value): bool
    {
        return ! $this->isBlank($value);
    }

    public function format(PropertyField $field): ?string
    {
        $values = array_filter(
            array: A::wrap($field->value()),
            callback: $this->isFilled(...)
        );

        $labels = array_map(
            fn (mixed $key) => I18n::translate("hksagentur.onoffice.values.{$field->key()}.{$key}")
                ?? $field->definition()?->permittedValue((string) $key)
                ?? (string) $key,
            $values,
        );

        return A::join($labels, ', ');
    }
}
