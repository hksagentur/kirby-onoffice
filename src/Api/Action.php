<?php

namespace Hks\OnOffice\Api;

use Hks\OnOffice\Api\Contracts\Action as ActionContract;
use Kirby\Toolkit\Str;
use LogicException;
use onOffice\SDK\onOfficeSDK;
use ReflectionClass;

abstract class Action implements ActionContract
{
    protected const ACTION_MAP = [
        'read' => onOfficeSDK::ACTION_ID_READ,
        'get' => onOfficeSDK::ACTION_ID_GET,
        'create' => onOfficeSDK::ACTION_ID_CREATE,
        'modify' => onOfficeSDK::ACTION_ID_MODIFY,
        'delete' => onOfficeSDK::ACTION_ID_DELETE,
        'do' => onOfficeSDK::ACTION_ID_DO,
    ];

    protected const RESOURCE_MAP = [
        'properties' => 'estate',
        'property' => 'estate',
        'propertyimages' => 'estatepictures',
        'propertyfiles' => 'file',
        'fielddefinitions' => 'fields',
    ];

    public function actionId(): string
    {
        $actionId = static::inferActionId();

        if (! $actionId || ! array_key_exists($actionId, static::ACTION_MAP)) {
            throw new LogicException(sprintf('Cannot derive action id from "%s"', static::class));
        }

        return static::ACTION_MAP[$actionId];
    }

    public function resourceType(): string
    {
        $resourceType = static::inferResourceType();

        if (! $resourceType || ! array_key_exists($resourceType, static::RESOURCE_MAP)) {
            throw new LogicException(sprintf('Cannot derive resource type from "%s"', static::class));
        }

        return static::RESOURCE_MAP[$resourceType];
    }

    public function parameters(): array
    {
        return [];
    }

    public function createFromResponse(Response $response): array|object
    {
        return $response->json();
    }

    protected static function classBasename(): string
    {
        return (new ReflectionClass(static::class))->getShortName();
    }

    protected static function inferActionId(): ?string
    {
        $matches = Str::match(static::classBasename(), '/^([A-Z][a-z]+)/');

        if (is_null($matches)) {
            return null;
        }

        return Str::lower($matches[1]);
    }

    protected static function inferResourceType(): ?string
    {
        $resourceType = Str::before(static::classBasename(), 'Action', caseInsensitive: true);
        $resourceType = Str::after($resourceType, static::inferActionId(), caseInsensitive: true);
        $resourceType = Str::lower($resourceType);

        return $resourceType;
    }
}
