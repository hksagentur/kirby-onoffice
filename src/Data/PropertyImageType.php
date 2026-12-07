<?php

namespace Hks\OnOffice\Data;

use Kirby\Toolkit\I18n;

enum PropertyImageType: string
{
    case TitleImage = 'Titelbild';
    case Panorama = 'Panorama';
    case Photo = 'Foto';
    case PhotoLarge = 'Foto_gross';
    case FloorPlan = 'Grundriss';
    case SitePlan = 'Lageplan';
    case EnergyScale = 'Epass_Skala';

    // case Expose = 'Expose';
    // case Link = 'Link';
    // case VideoLink = 'Film-Link';
    // case OguloLink = 'Ogulo-Link';
    // case ObjectLink = 'Objekt-Link';

    public static function of(string|self $value): ?self
    {
        return $value instanceof self ? $value : self::tryFrom($value);
    }

    public static function all(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function name(): string
    {
        return $this->name;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function label(): string
    {
        return I18n::translate("hksagentur.onoffice.propertyImageType.{$this->value}");
    }
}
