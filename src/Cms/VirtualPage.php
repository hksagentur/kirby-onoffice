<?php

namespace Hks\OnOffice\Cms;

use Kirby\Cms\Page;
use Kirby\Content\Lock;

class VirtualPage extends Page
{
    public function lock(): Lock
    {
        return new Lock();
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
