<?php

namespace Hks\OnOffice\Cms;

use Kirby\Cms\File;
use Kirby\Content\Lock;

class VirtualFile extends File
{
    protected int $fileSize = 0;
    protected int $modifiedFile = 0;

    public function __construct(array $props)
    {
        $this->setSize($props['filesize'] ?? 0);
        $this->setModifiedFile($props['modified'] ?? 0);

        parent::__construct($props);
    }

    public function lock(): Lock
    {
        return new Lock();
    }

    public function url(): string
    {
        return $this->url;
    }

    public function root(): ?string
    {
        return $this->url;
    }

    public function size(): int
    {
        return $this->fileSize;
    }

    public function setSize(int $size): static
    {
        $this->fileSize = $size;

        return $this;
    }

    public function modifiedFile(): int
    {
        return $this->modifiedFile;
    }

    public function setModifiedFile(int $timestamp): static
    {
        $this->modifiedFile = $timestamp;

        return $this;
    }
}
