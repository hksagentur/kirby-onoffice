<?php

namespace Hks\OnOffice\Cms;

use Hks\OnOffice\Api\Actions\GetFieldDefinitionsAction;
use Hks\OnOffice\Api\Actions\GetPropertyImagesAction;
use Hks\OnOffice\Api\Actions\ReadPropertiesAction;
use Hks\OnOffice\Api\Client;
use Hks\OnOffice\Api\Contracts\PaginatableAction;
use Hks\OnOffice\Data\FieldDefinition;
use Hks\OnOffice\Data\FieldDefinitions;
use Hks\OnOffice\Data\Property;
use Hks\OnOffice\Data\Properties;
use Hks\OnOffice\Data\PropertyImages;
use Hks\OnOffice\Data\PropertyStatus;
use Kirby\Cms\Page;
use Kirby\Cms\Pages;
use Kirby\Http\Uri;
use Kirby\Plugin\Plugin;
use Kirby\Toolkit\BlockCollectionAccess;
use Kirby\Toolkit\Collection;
use Kirby\Toolkit\Obj;

class PropertiesPage extends Page
{
    protected ?Client $client = null;
    protected ?FieldDefinitions $fieldDefinitions = null;

    public function apiVersion(): string
    {
        return $this->content()->onOfficeApiVersion()->or(
            $this->onOfficePluginOption('api.version', 'latest')
        )->value();
    }

    #[BlockCollectionAccess]
    public function apiCredentials(): Obj
    {
        return new Obj([
            'key' => $this->content()->onOfficeApiKey()->or(
                $this->onOfficePluginOption('api.credentials.key')
            )->value(),
            'secret' => $this->content()->onOfficeApiSecret()->or(
                $this->onOfficePluginOption('api.credentials.secret')
            )->value(),
        ]);
    }

    public function cacheKey(): string
    {
        return $this->content()->onOfficeCacheKey()->or(
            $this->onOfficePluginOption('cache.key', 'api')
        )->value();
    }

    public function cacheDuration(): int
    {
        return $this->content()->onOfficeCacheDuration()->or(
            $this->onOfficePluginOption('cache.duration', 3600)
        )->toInt();
    }

    public function client(): Client
    {
        return $this->client ??= new Client(
            apiKey: $this->apiCredentials()->key(),
            apiSecret: $this->apiCredentials()->secret(),
            apiVersion: $this->apiVersion(),
            cacheKey: $this->cacheKey(),
            cacheDuration: $this->cacheDuration(),
        );
    }

    public function children(): Pages
    {
        return $this->children ??= $this->childrenAndDrafts()->filterBy(
            fn (PropertyPage $page) => !$page->isDraft()
        );
    }

    public function drafts(): Pages
    {
        return $this->drafts ??= $this->childrenAndDrafts()->filterBy(
            fn (PropertyPage $page) => $page->isDraft()
        );
    }

    public function childrenAndDrafts(): Pages
    {
        if ($this->childrenAndDrafts instanceof Pages) {
            return $this->childrenAndDrafts;
        }

        $properties = $this->fetchAll();

        $images = $this->fetchImages([
            'properties' => $properties->pluck('id'),
        ]);

        return $this->childrenAndDrafts = $this->newPages($properties->map(
            fn (Property $property) => $this->newPage(
                $property,
                $images->get($property->id) ?? new PropertyImages(),
            )
        ));
    }

    public function hasFieldDefinitions(): bool
    {
        return $this->fieldDefinitions()->isNotEmpty();
    }

    public function fieldDefinitions(): FieldDefinitions
    {
        return $this->fieldDefinitions ??= $this->fetchFieldDefinitions();
    }

    public function hasFieldDefinition(string $key): bool
    {
        return $this->fieldDefinition($key) !== null;
    }

    public function fieldDefinition(string $key): ?FieldDefinition
    {
        return $this->fieldDefinitions()->get($key);
    }

    /**
     * @return string[]
     */
    public function requiredFields(): array
    {
        return [
            'Id',
            'objektnr_extern',
            'objekttitel',
            'status',
            'veroeffentlichen',
            'erstellt_am',
        ];
    }

    /**
     * @return string[]
     */
    public function additionalFields(): array
    {
        return $this->onOfficePluginOption('api.fields', []);
    }

    /**
     * @return string[]
     */
    public function requestedFields(): array
    {
        return array_values(array_unique([
            ...$this->requiredFields(),
            ...$this->additionalFields(),
        ]));
    }

    public function fetch(array $options = []): Properties
    {
        $kirby = $this->kirby();

        $request = $kirby->request();
        $config = $kirby->option('pagination', []);

        $options['method'] ??= $config['method'] ?? 'param';
        $options['variable'] ??= $config['variable'] ?? 'page';
        $options['limit'] ??= $config['limit'] ?? 20;

        $options['url'] ??= new Uri($kirby->url('current'), [
            'params' => $request->params()->toArray(),
            'query' => $request->query()->toArray(),
        ]);

        $options['page'] ??= match ($options['method']) {
            'query' => $options['url']->query()->get($options['variable'], 1),
            'param' => $options['url']->params()->get($options['variable'], 1),
            default => 1,
        };

        return $this->client()->send(
            (new ReadPropertiesAction())
                ->with($this->requestedFields())
                ->offset(($options['page'] - 1) * $options['limit'])
                ->limit($options['limit'])
                ->where('status', '!=', PropertyStatus::Archived->value())
        )->dto();
    }

    public function fetchAll(array $options = []): Properties
    {
        $perPage = $options['limit'] ?? PaginatableAction::MAX_LIMIT;

        $pages = $this->client()->paginate(
            (new ReadPropertiesAction())
                ->with($this->requestedFields())
                ->where('status', '!=', PropertyStatus::Archived->value()),
            $perPage,
        );

        $properties = [];

        foreach ($pages as $response) {
            $properties = [
                ...$properties,
                ...$response->dto()->values(),
            ];
        }

        return new Properties($properties);
    }

    /** @return Collection<PropertyImages> */
    public function fetchImages(array $options = []): Collection
    {
        return $this->client()->send(
            (new GetPropertyImagesAction($options['properties'] ?? []))
                ->only($options['categories'] ?? ['*'])
        )->dto();
    }

    public function fetchFieldDefinitions(array $options = []): FieldDefinitions
    {
        return $this->client()->send(
            new GetFieldDefinitionsAction(
                language: $options['language'] ?? $this->onOfficePluginOption('api.language', 'DEU'),
            )
        )->dto();
    }

    /** @param iterable<PropertyPage> $pages */
    protected function newPages(iterable $pages = []): Pages
    {
        return new Pages($pages, $this);
    }

    protected function newPage(Property $property, ?PropertyImages $images = null): PropertyPage
    {
        return $property->toPage([
            'parent' => $this,
            'images' => $images,
        ]);
    }

    protected function onOfficePlugin(): Plugin
    {
        return $this->kirby()->plugin('hksagentur/onoffice');
    }

    protected function onOfficePluginOption(string $key, mixed $default = null): mixed
    {
        return $this->onOfficePlugin()->option($key) ?? $default;
    }
}
