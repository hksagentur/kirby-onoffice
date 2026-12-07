<?php

namespace Hks\OnOffice\Api\Actions;

use Hks\OnOffice\Api\Action;
use Hks\OnOffice\Api\Concerns\HasCategories;
use Hks\OnOffice\Api\Concerns\HasDimensions;
use Hks\OnOffice\Api\Response;
use Hks\OnOffice\Data\PropertyImage;
use Hks\OnOffice\Data\PropertyImageCollection;
use Kirby\Toolkit\A;
use Kirby\Toolkit\Collection;

class GetPropertyImagesAction extends Action
{
    use HasCategories;
    use HasDimensions;

    public function __construct(
        protected readonly int|array $properties
    ) {
    }

    public function property(): int
    {
        return A::first($this->properties());
    }

    public function properties(): array
    {
        return A::wrap($this->properties);
    }

    public function parameters(): array
    {
        return [
            'publicationSetting' => 'Homepage',
            'estateids' => $this->properties(),
            'categories' => $this->categories(),
            'size' => $this->size(),
        ];
    }

    /**
     * @return Collection<PropertyImageCollection>
     */
    public function createFromResponse(Response $response): Collection
    {
        /** @var array<int, PropertyImage[]> */
        $images = [];

        foreach ($response->records() as $record) {
            $property = $record['elements'][0]['estateid'] ?? null;

            if (! $property) {
                continue;
            }

            $images[$property][] = PropertyImage::fromArray([
                'id' => $record['id'],
                ...$record['elements'][0],
            ]);
        }

        /** @var array<int, PropertyImageCollection> */
        $collections = [];

        foreach ($this->properties() as $property) {
            $collections[$property] = new PropertyImageCollection($images[$property] ?? []);
        }

        return new Collection($collections);
    }
}
