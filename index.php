<?php

Kirby::plugin('hksagentur/onoffice', [
    'options' => [
        'cache.api' => true,
        'cache.images' => true,
        'api' => [
            'language' => getenv('ONOFFICE_API_LANGUAGE') ?: 'DEU',
            'version' => getenv('ONOFFICE_API_VERSION') ?: 'latest',
            'credentials' => [
                'key' => getenv('ONOFFICE_API_KEY'),
                'secret' => getenv('ONOFFICE_API_SECRET'),
            ],
            'cache' => [
                'key' => getenv('ONOFFICE_CACHE_KEY') ?: 'api',
                'duration' => 3600,
            ],
            'fields' => [
                'Id',
                'objekttyp',
                'objektart',
                'objektnr_extern',
                'objekttitel',
                'objektbeschreibung',
                'status',
                'veroeffentlichen',
                'strasse',
                'hausnummer',
                'plz',
                'ort',
                'laengengrad',
                'breitengrad',
                'erstellt_am',
                'geaendert_am',
            ],
        ],
        'formatters' => [
            'boolean' => Hks\OnOffice\Cms\Formatters\BooleanFormatter::class,
            'singleselect' => Hks\OnOffice\Cms\Formatters\SelectFormatter::class,
            'multiselect' => Hks\OnOffice\Cms\Formatters\SelectFormatter::class,
        ],
    ],
    'areas' => require __DIR__ . '/config/areas.php',
    'fieldMethods' => require __DIR__ . '/config/methods/field.php',
    'blueprints' => require __DIR__ . '/config/blueprints.php',
    'collections' => require __DIR__ . '/config/collections.php',
    'routes' => require __DIR__ . '/config/routes.php',
    'translations' => require __DIR__ . '/config/translations.php',
    'pageModels' => require __DIR__ . '/config/models/page.php',
]);
