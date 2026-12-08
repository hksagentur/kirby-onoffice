<?php

namespace Hks\OnOffice\Cms\Formatters;

use Hks\OnOffice\Cms\PropertyField;
use Hks\OnOffice\Cms\Contracts\Formatter;
use Kirby\Toolkit\I18n;

class BooleanFormatter implements Formatter
{
    public function format(PropertyField $field): ?string
    {
        $value = filter_var($field->value(), FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false';

        return I18n::translate("hksagentur.onoffice.values.{$field->key()}.{$value}")
            ?? I18n::translate("hksagentur.onoffice.values.boolean.{$value}");
    }
}
