<?php

use Hks\OnOffice\Text\ListingProse;
use Hks\OnOffice\Text\ListingTitle;
use Kirby\Cms\App;
use Kirby\Content\Field;

return [
    'toListingTitle' => function (Field $field, array $options = []): ListingTitle {
        $text = App::instance()->apply('hksagentur.onoffice.listingtitle:before', [
            'text' => (string) $field->value(),
            'field' => $field,
            'options' => $options,
        ], 'text');

        return ListingTitle::parse($text, $options);
    },
    'toListingProse' => function (Field $field, array $options = []): ListingProse {
        $text = App::instance()->apply('hksagentur.onoffice.listingprose:before', [
            'text' => (string) $field->value(),
            'field' => $field,
            'options' => $options,
        ], 'text');

        return ListingProse::parse($text, $options);
    },
];
