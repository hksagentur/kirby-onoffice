<?php

namespace Hks\OnOffice\Cms;

use Kirby\Cms\Url;
use Kirby\Exception\InvalidArgumentException;

class PropertyFile extends VirtualFile
{
    protected int $onOfficeId;

    public function __construct(array $props)
    {
        $id = $props['onOfficeId'] ?? null;

        $url = $props['url'] ?? null;
        $parent = $props['parent'] ?? null;

        if (! isset($id)) {
            throw new InvalidArgumentException(
                message: 'The onOffice ID is required'
            );
        }

        if (! isset($url) && ! ($parent instanceof PropertyPage)) {
            throw new InvalidArgumentException(
                message: 'A file without URL needs a property page as parent'
            );
        }

        parent::__construct($props);

        $this->setOnOfficeId($id);

        $this->setUrl($url ?? Url::to(sprintf(
            'onoffice/property/%s/file/%s.%s',
            $parent->onOfficeId(),
            $id,
            $this->extension(),
        )));
    }

    public function onOfficeId(): int
    {
        return $this->onOfficeId;
    }

    protected function setOnOfficeId(int $id): static
    {
        $this->onOfficeId = $id;

        return $this;
    }
}
