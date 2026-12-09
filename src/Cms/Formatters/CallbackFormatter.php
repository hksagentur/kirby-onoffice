<?php

namespace Hks\OnOffice\Cms\Formatters;

use Closure;
use Hks\OnOffice\Cms\Contracts\Formatter;
use Hks\OnOffice\Cms\PropertyField;


class CallbackFormatter implements Formatter
{
    /**
     * @param Closure(PropertyField): ?string $callback
     */
    public function __construct(
        protected Closure $callback,
    ) {
    }

    public function format(PropertyField $field): ?string
    {
        return ($this->callback)($field);
    }
}
