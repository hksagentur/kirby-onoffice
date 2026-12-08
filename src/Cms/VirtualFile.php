<?php

namespace Hks\OnOffice\Cms;

use Kirby\Cms\File;
use Kirby\Content\Lock;
use Kirby\Content\MemoryStorage;
use Kirby\Content\Storage;
use Kirby\Filesystem\F;

class VirtualFile extends File
{
    protected int $fileSize = 0;
    protected int $modifiedFile = 0;

    public function __construct(array $props)
    {
        parent::__construct($props);

        $this->setSize($props['filesize'] ?? 0);
        $this->setModifiedFile($props['modified'] ?? 0);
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
        return $this->url();
    }

    public function name(): string
    {
        return F::name($this->filename());
    }

    public function extension(): string
    {
        return F::extension($this->filename());
    }

    public function size(): int
    {
        return $this->fileSize;
    }

    public function modifiedFile(): int
    {
        return $this->modifiedFile;
    }

    public function storage(): Storage
    {
        return $this->storage ??= new MemoryStorage($this);
    }

    protected function setUrl(?string $url = null): static
    {
        $this->url = $url;

        return $this;
    }

    protected function setSize(int $size): static
    {
        $this->fileSize = $size;

        return $this;
    }

    protected function setModifiedFile(int $timestamp): static
    {
        $this->modifiedFile = $timestamp;

        return $this;
    }
}
