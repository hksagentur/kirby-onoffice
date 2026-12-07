<?php

namespace Hks\OnOffice\Data;

use Kirby\Cms\File;
use Stringable;

readonly class ImageUrl implements Stringable
{
    public function __construct(
        public string $path,
        public ?int $width = null,
        public ?int $height = null,
    ) {
    }

    public static function of(File|PropertyImage $file): static
    {
        return static::from($file->url());
    }

    public static function from(string $url): static
    {
        if (preg_match('/^(.*)@(\d+)x(\d+)$/', $url, $matches) !== 1) {
            return new static($url);
        }

        return new static($matches[1], (int) $matches[2], (int) $matches[3]);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function width(): ?int
    {
        return $this->width;
    }

    public function height(): ?int
    {
        return $this->height;
    }

    public function size(): ?string
    {
        return $this->width !== null && $this->height !== null
            ? "{$this->width}x{$this->height}"
            : null;
    }

    public function fit(int $width, int $height): static
    {
        return new static($this->path, $width, $height);
    }

    public function unscaled(): static
    {
        return $this->fit(8000, 8000);
    }

    public function toString(): string
    {
        $size = $this->size();

        if ($size) {
            return "{$this->path}@{$size}";
        }

        return $this->path;
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
