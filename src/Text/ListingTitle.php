<?php

namespace Hks\OnOffice\Text;

use Stringable;

/**
 * Parse a text written in the conventions of property listings.
 */
class ListingTitle implements Stringable
{
    protected array $options;

    /**
     * @param string[] $parts
     */
    public function __construct(
        protected array $parts = [],
        array $options = [],
    ) {
        $this->options = [
            ...$this->defaults(),
            ...$options,
        ];
    }

    public static function parse(string $text, array $options = []): static
    {
        $parts = array_map(
            fn (string $part) => ListingMarkup::collapse(ListingMarkup::strip($part)),
            explode(ListingMarkup::SEPARATOR, $text),
        );

        return new static(
            parts: array_values(array_filter($parts, fn (string $part) => $part !== '')),
            options: $options,
        );
    }

    public function isEmpty(): bool
    {
        return $this->parts === [];
    }

    public function isNotEmpty(): bool
    {
        return ! $this->isEmpty();
    }

    public function defaults(): array
    {
        return [
            'glue' => ', ',
            'separator' => ' – ',
        ];
    }

    /**
     * @return string[]
     */
    public function parts(): array
    {
        return $this->parts;
    }

    public function title(): string
    {
        return $this->parts[0] ?? '';
    }

    public function subtitle(): string
    {
        return implode($this->options['glue'], array_slice($this->parts, 1));
    }

    public function text(): string
    {
        $subtitle = $this->subtitle();

        return $subtitle !== ''
            ? $this->title() . $this->options['separator'] . $subtitle
            : $this->title();
    }

    public function __toString(): string
    {
        return $this->text();
    }
}
