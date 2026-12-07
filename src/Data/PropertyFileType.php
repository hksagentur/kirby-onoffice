<?php

namespace Hks\OnOffice\Data;

enum PropertyFileType: string
{
    /** Image Types */

    case TitleImage = 'Titelbild';
    case Photo = 'Foto';
    case PhotoLarge = 'Foto_gross';
    case FloorPlan = 'Grundriss';
    case Panorama = 'Panorama';
    case SitePlan = 'Lageplan';
    case EnergyScale = 'Epass_Skala';

    /** Document Types */

    case Advertisement = 'Anzeigen';
    case Banner = 'Banner';
    case CityMap = 'Stadtplan';
    case Document = 'Dokument';
    case EnergyPass = 'Energieausweis';
    case Expose = 'Expose';
    case FinancingExample = 'Finanzierungsbeispiel';
    case Link = 'Link';
    case Logo = 'LOGO';
    case Notice = 'Aushang';
    case ObjectLink = 'Objekt-Link';
    case OguloLink = 'Ogulo-Link';
    case QrCode = 'QR-Code';
    case RentSchedule = 'Mietaufstellung';
    case VideoLink = 'Film-Link';

    public static function of(string|self $value): ?self
    {
        return $value instanceof self ? $value : self::tryFrom($value);
    }

    public static function all(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function imageTypes(): array
    {
        return array_values(array_filter(static::cases(), fn (self $case) => $case->isImage()));
    }

    public static function documentTypes(): array
    {
        return array_values(array_filter(static::cases(), fn (self $case) => $case->isDocument()));
    }

    public function isImage(): bool
    {
        return PropertyImageType::tryFrom($this->value) !== null;
    }

    public function isDocument(): bool
    {
        return ! $this->isImage();
    }

    public function name(): string
    {
        return $this->name;
    }

    public function value(): string
    {
        return $this->value;
    }
}
