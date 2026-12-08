<?php

namespace Hks\OnOffice\Text;

use Kirby\Toolkit\Escape;
use Stringable;

/**
 * A long text written in the conventions of property listings.
 *
 * Blank lines separate paragraphs, lines starting with a dash or bullet are list
 * items. Its HTML escapes everything but that structure and emphasis, so markup or
 * KirbyTags in onOffice never reach the page.
 */
class ListingProse implements Stringable
{
    protected array $options;

    /**
     * @param array<array{type: 'paragraph'|'list', lines: string[]}> $blocks
     */
    public function __construct(
        protected array $blocks = [],
        array $options = [],
    ) {
        $this->options = [
            ...$this->defaults(),
            ...$options,
        ];
    }

    public static function parse(string $text, array $options = []): static
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        $blocks = [];

        foreach (preg_split('/\n\s*\n/u', $text) ?: [] as $chunk) {
            $blocks = [
                ...$blocks,
                ...static::group(explode("\n", $chunk)),
            ];
        }

        return new static(blocks: $blocks, options: $options);
    }

    public function isEmpty(): bool
    {
        return $this->blocks === [];
    }

    public function isNotEmpty(): bool
    {
        return ! $this->isEmpty();
    }

    public function defaults(): array
    {
        return [
            'breaks' => false,
        ];
    }

    /**
     * @return array<array{type: 'paragraph'|'list', lines: string[]}>
     */
    public function blocks(): array
    {
        return $this->blocks;
    }

    public function toHtml(): string
    {
        return implode("\n", array_map(
            fn (array $block) => match ($block['type']) {
                'list' => $this->list($block['lines']),
                default => $this->paragraph($block['lines']),
            },
            $this->blocks,
        ));
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }

    /**
     * @param string[] $lines
     */
    protected function list(array $lines): string
    {
        $items = array_map(fn (string $line) => '<li>' . $this->inline($line) . '</li>', $lines);

        return '<ul>' . implode('', $items) . '</ul>';
    }

    /**
     * @param string[] $lines
     */
    protected function paragraph(array $lines): string
    {
        $glue = $this->options['breaks'] ? '<br>' : ' ';

        return '<p>' . implode($glue, array_map($this->inline(...), $lines)) . '</p>';
    }

    protected function inline(string $text): string
    {
        return ListingMarkup::emphasize(Escape::html($text));
    }

    /**
     * Group the lines of one chunk into runs of list items and of other lines.
     *
     * @param string[] $lines
     * @return array<array{type: 'paragraph'|'list', lines: string[]}>
     */
    protected static function group(array $lines): array
    {
        $groups = [];

        foreach ($lines as $line) {
            $line = ListingMarkup::collapse($line);

            if ($line === '') {
                continue;
            }

            $type = ListingMarkup::isListItem($line) ? 'list' : 'paragraph';
            $line = $type === 'list' ? ListingMarkup::stripListMarker($line) : $line;
            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['type'] === $type) {
                $groups[$last]['lines'][] = $line;
            } else {
                $groups[] = ['type' => $type, 'lines' => [$line]];
            }
        }

        return $groups;
    }
}
