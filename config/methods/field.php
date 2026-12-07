<?php

use Hks\OnOffice\Text\ListingText;
use Kirby\Cms\App;
use Kirby\Content\Field;

return [
    'listingText' => function (Field $field, string|array $options = []): Field {
        $kirby = App::instance();

        $options = match (true) {
            is_string($options) => ['format' => $options],
            default => $options,
        };

        $text = $kirby->apply('hksagentur.onoffice.listingtext:before', [
            'text' => (string) $field->value(),
            'field' => $field,
            'options' => $options,
        ], 'text');

        $text = (new ListingText($options))->parse($text);

        $field->value = $kirby->apply('hksagentur.onoffice.listingtext:after', [
            'text' => $text,
            'field' => $field,
            'options' => $options,
        ], 'text');

        return $field;
    },
];
