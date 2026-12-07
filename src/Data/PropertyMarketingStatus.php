<?php

namespace Hks\OnOffice\Data;

use Kirby\Toolkit\I18n;

enum PropertyMarketingStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';

    public function isAvailable(): bool
    {
        return $this === self::Available;
    }

    public function label(): string
    {
        return I18n::translate("hksagentur.onoffice.propertyMarketingStatus.{$this->value}");
    }
}
