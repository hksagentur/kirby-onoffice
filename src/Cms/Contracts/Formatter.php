<?php

namespace Hks\OnOffice\Cms\Contracts;

use Hks\OnOffice\Cms\PropertyField;

interface Formatter
{
    public function format(PropertyField $field): ?string;
}
