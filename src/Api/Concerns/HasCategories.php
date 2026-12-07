<?php

namespace Hks\OnOffice\Api\Concerns;

use Hks\OnOffice\Data\PropertyImageType;
use Kirby\Toolkit\A;

trait HasCategories
{
    protected array $categories = ['*'];

    public function categories(): array
    {
        return $this->categories === ['*']
            ? PropertyImageType::all()
            : $this->categories;
    }

    public function only(string|array|PropertyImageType $categories): static
    {
        $this->categories = array_values(array_filter(array_map(
            fn (string|PropertyImageType $category) => $category !== '*'
                ? PropertyImageType::of($category)?->value()
                : '*',
            A::wrap($categories),
        )));

        return $this;
    }
}
