<?php

namespace Hks\OnOffice\Cms;

use Hks\OnOffice\Api\Actions\GetPropertyImagesAction;
use Hks\OnOffice\Api\Actions\ReadPropertiesAction;
use Hks\OnOffice\Api\Client;
use Hks\OnOffice\Data\Property;
use Hks\OnOffice\Data\PropertyCollection;
use Hks\OnOffice\Data\PropertyImageCollection;
use Hks\OnOffice\Data\PropertyImageType;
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
            'categories' => PropertyImageType::TitleImage,
        ]);

        return $this->childrenAndDrafts = $this->newPages($properties->map(
            fn (Property $property) => $this->newPage(
                $property,
                $images->get($property->id) ?? new PropertyImageCollection(),
            )
        ));
    }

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

    public function fetch(array $options = []): PropertyCollection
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
                ->offset(($options['page'] - 1) * $options['limit'])
                ->limit($options['limit'])
                ->where('status', '!=', PropertyStatus::Archived->value())
        )->dto();
    }

    public function fetchAll(array $options = []): PropertyCollection
    {
        return $this->client()->send(
            (new ReadPropertiesAction())
                ->limit($options['limit'] ?? ReadPropertiesAction::MAX_LIMIT)
                ->where('status', '!=', PropertyStatus::Archived->value())
        )->dto();
    }

    /** @return Collection<PropertyImageCollection> */
    public function fetchImages(array $options = []): Collection
    {
        return $this->client()->send(
            (new GetPropertyImagesAction($options['properties'] ?? []))
                ->only($options['categories'] ?? ['*'])
        )->dto();
    }

    /** @param iterable<PropertyPage> $pages */
    protected function newPages(iterable $pages = []): Pages
    {
        return new Pages($pages, $this);
    }

    protected function newPage(Property $property, ?PropertyImageCollection $coverImages = null): PropertyPage
    {
        return $property->toPage($this)->setCoverImages($coverImages);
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
