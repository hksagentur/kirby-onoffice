<?php

namespace Hks\OnOffice\Cms;

use Kirby\Cms\Page;
use Kirby\Content\Lock;
use Kirby\Content\MemoryStorage;
use Kirby\Content\Storage;

class VirtualPage extends Page
{
    public function lock(): Lock
    {
        return new Lock();
    }

    public function storage(): Storage
    {
        return $this->storage ??= new MemoryStorage($this);
    }

    public function mediaRoot(): string
    {
        return $this->kirby()->root('media') . '/onoffice/' . $this->id();
    }

    public function mediaUrl(): string
    {
        return $this->kirby()->url('media') . '/onoffice/' . $this->id();
    }
}
