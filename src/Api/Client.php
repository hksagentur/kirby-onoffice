<?php

namespace Hks\OnOffice\Api;

use Hks\OnOffice\Api\Contracts\Action;
use Hks\OnOffice\Api\Contracts\IdentifiableAction;
use Hks\OnOffice\Api\Contracts\PaginatableAction;
use Kirby\Cache\Cache;
use Kirby\Cms\App;
use onOffice\SDK\onOfficeSDK;

class Client
{
    protected Cache $cache;
    protected onOfficeSDK $sdk;

    public function __construct(
        #[\SensitiveParameter]
        protected string $apiKey,
        #[\SensitiveParameter]
        protected string $apiSecret,
        protected string $apiVersion = 'latest',
        protected string $cacheKey = 'api',
        protected int $cacheDuration = 3600,
    ) {
        $this->sdk = new onOfficeSDK();
        $this->cache = App::instance()->cache("hksagentur.onoffice.{$cacheKey}");

        $this->sdk->setApiVersion($apiVersion);
    }

    public function shouldCache(): bool
    {
        return $this->cacheDuration > 0;
    }

    public function useCache(int $duration): static
    {
        $this->cacheDuration = $duration;

        return $this;
    }

    public function disableCache(): static
    {
        $this->cacheDuration = 0;

        return $this;
    }

    public function hasCredentials(): bool
    {
        return $this->apiKey !== '' && $this->apiSecret !== '';
    }

    public function send(Action $action): Response
    {
        if (! $this->hasCredentials()) {
            return new Response([], $action);
        }

        $data = $this->cache->get(
            $key = $this->generateKey($action)
        );

        if ($data !== null) {
            return new Response($data, $action);
        }

        $data = $this->fetch($action);

        // The SDK returns nothing for a failed call, which would otherwise be cached as well.
        if ($this->shouldCache() && $data !== []) {
            $this->cache->set($key, $data, (int) ($this->cacheDuration / 60));
        }

        return new Response($data, $action);
    }

    public function paginate(PaginatableAction $action, int $perPage = PaginatableAction::MAX_LIMIT): Paginator
    {
        return new Paginator($this, $action, $perPage);
    }

    protected function generateKey(Action $action): string
    {
        $segments = match (true) {
            $action instanceof IdentifiableAction => [
                $action->actionId(),
                $action->resourceType(),
                $action->resourceId(),
                $action->identifier(),
            ],
            default => [
                $action->actionId(),
                $action->resourceType(),
            ],
        };

        return $action->resourceType() . '-' . md5(implode(':', [
            ...$segments,
            json_encode($action->parameters())
        ]));
    }

    protected function fetch(Action $action): array
    {
        $handle = match (true) {
            $action instanceof IdentifiableAction => $this->sdk->call(
                $action->actionId(),
                $action->resourceId(),
                $action->identifier(),
                $action->resourceType(),
                $action->parameters(),
            ),
            default => $this->sdk->callGeneric(
                $action->actionId(),
                $action->resourceType(),
                $action->parameters()
            ),
        };

        $this->sdk->sendRequests($this->apiKey, $this->apiSecret);
        return $this->sdk->getResponseArray($handle) ?? [];
    }
}
