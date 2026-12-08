<?php

namespace Hks\OnOffice\Text;

/**
 * The markup agents use in property listings.
 *
 * Neither onOffice nor the portals document it: `|` separates a title from its
 * additions, `*…*` emphasises words and lines starting with a dash or bullet list
 * things.
 */
class ListingMarkup
{
    public const LIST_ITEM = '/^[-–•*]\s+/u';

    public const EMPHASIS = '/(?<![\p{L}\p{N}*])\*(?=\S)(.+?)(?<=\S)\*(?![\p{L}\p{N}*])/u';
    public const SEPARATOR = '|';

    /**
     * Check if a line is a list item.
     *
     * @param string $line
     * @return bool
     */
    public static function isListItem(string $line): bool
    {
        return preg_match(static::LIST_ITEM, $line) === 1;
    }

    /**
     * Strip emphasis markup from the text.
     */
    public static function strip(string $text): string
    {
        return preg_replace(static::EMPHASIS, '$1', $text) ?? $text;
    }

    /**
     * Wrap emphasised words of escaped HTML in `<em>`.
     */
    public static function emphasize(string $html): string
    {
        return preg_replace(static::EMPHASIS, '<em>$1</em>', $html) ?? $html;
    }

    /**
     * Collapse consecutive whitespace into a single space and trim the text.
     */
    public static function collapse(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Strip the list marker from the beginning of a line.
     */
    public static function stripListMarker(string $line): string
    {
        return preg_replace(static::LIST_ITEM, '', $line) ?? $line;
    }
}
