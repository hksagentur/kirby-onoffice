<?php

namespace Hks\OnOffice\Cms;

use Closure;
use Hks\OnOffice\Cms\Contracts\Formatter;
use Hks\OnOffice\Cms\Formatters\CallbackFormatter;
use Hks\OnOffice\Data\FieldDefinition;
use Kirby\Content\Field;
use Kirby\Toolkit\A;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\Str;

class PropertyField extends Field
{
    public function __construct(
        PropertyPage $parent,
        string $key,
        mixed $value
    ) {
        parent::__construct($parent, $key, $value);
    }

    public function hasDefinition(): bool
    {
        return $this->parent()->hasFieldDefinition($this->key());
    }

    public function definition(): ?FieldDefinition
    {
        return $this->parent()->fieldDefinition($this->key());
    }

    public function parent(): PropertyPage
    {
        return $this->parent;
    }

    public function label(): Field
    {
        return new Field(
            parent: $this->parent(),
            key: Str::studly($this->key()).'Label',
            value: I18n::translate("hksagentur.onoffice.fields.{$this->key()}")
                ?? $this->definition()?->label()
                ?? $this->key(),
        );
    }

    public function text(): Field
    {
        $text = A::join(A::wrap($this->value()), ', ');

        return new Field(
            parent: $this->parent(),
            key: Str::studly($this->key()).'Text',
            value: $this->isEmpty() ? $text : ($this->formatter()?->format($this) ?? $text),
        );
    }

    public function formatter(): ?Formatter
    {
        $formatter = $this->formatterByKey($this->key())
            ?? $this->formatterByType($this->definition()?->type());

        return match (true) {
            $formatter instanceof Closure => new CallbackFormatter($formatter),
            is_string($formatter) => new $formatter(),
            default => $formatter,
        };
    }

    public function or(mixed $fallback = null): static
    {
        if ($fallback instanceof Field && ! $fallback instanceof self) {
            $fallback = $fallback->value();
        }

        return parent::or($fallback);
    }

    protected function formatterByKey(?string $key): Formatter|Closure|string|null
    {
        if (! $key) {
            return null;
        }

        $formatters = $this->parent()->fieldFormatters();

        return $formatters[$key] ?? null;
    }

    protected function formatterByType(?string $type): Formatter|Closure|string|null
    {
        if (! $type) {
            return null;
        }

        $formatters = $this->parent()->kirby()->option('hksagentur.onoffice.formatters') ?? [];

        return $formatters[$type] ?? null;
    }
}
