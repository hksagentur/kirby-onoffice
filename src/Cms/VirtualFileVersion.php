<?php

namespace Hks\OnOffice\Cms;

use Kirby\Cms\FileVersion;

class VirtualFileVersion extends FileVersion
{
    public function save(): static
    {
        return $this;
    }
}
