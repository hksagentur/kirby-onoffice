<?php

namespace Hks\OnOffice\Text;

use Kirby\Toolkit\Obj;
use Kirby\Toolkit\Str;

/**
 * Parse a text written in the conventions of property listings.
 */
class ListingText
{
    public const EMPHASIS = '/(?<![\p{L}\p{N}*])\*(?=\S)(.+?)(?<=\S)\*(?![\p{L}\p{N}*])/u';

    protected array $options;

    public function __construct(array $options = [])
    {
        $this->options = [
            ...$this->defaults(),
            ...$options,
        ];
    }

    public function defaults(): array
    {
        return [
            'format' => '{{ text }}',
            'glue' => ', ',
            'separator' => ' – ',
            'html' => false,
        ];
    }

    public function parse(string $text): string
    {
        $data = $this->segments($text);

        $data['parts'] = new Obj($data['parts']);

        return $this->options['html']
            ? Str::safeTemplate($this->options['format'], $data)
            : Str::template($this->options['format'], $data);
    }

    /**
     * @return array{text: string, title: string, subtitle: string, parts: string[]}
     */
    public function segments(string $text): array
    {
        $parts = array_map(
            fn (string $part) => $this->clean($part),
            explode('|', $text),
        );

        $parts = array_values(array_filter($parts, fn (string $part) => $part !== ''));

        $title = $parts[0] ?? '';
        $subtitle = implode($this->options['glue'], array_slice($parts, 1));

        return [
            'text' => $subtitle !== '' ? $title . $this->options['separator'] . $subtitle : $title,
            'title' => $title,
            'subtitle' => $subtitle,
            'parts' => $parts,
        ];
    }

    protected function clean(string $part): string
    {
        $part = preg_replace(static::EMPHASIS, '$1', $part) ?? $part;
        $part = preg_replace('/\s+/u', ' ', $part) ?? $part;

        return trim($part);
    }
}
