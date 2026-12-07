<?php

use Kirby\Cms\App;
use Kirby\Toolkit\I18n;

return [
    'onoffice' => fn (App $kirby) => [
        'dialogs' => [
            'onoffice/clear-cache' => [
                'load' => fn () => [
                    'component' => 'k-remove-dialog',
                    'props' => [
                        'text' => I18n::translate('hksagentur.onoffice.dialogs.clearCache.text'),
                        'size' => 'medium',
                        'submitButton' => [
                            'text'  => I18n::translate('hksagentur.onoffice.dialogs.clearCache.submit'),
                            'icon'  => 'refresh',
                            'theme' => 'notice',
                        ],
                    ],
                ],
                'submit' => function () use ($kirby) {
                    $cache = $kirby->cache('hksagentur.onoffice.api');

                    if ($cache->flush()) {
                        return [
                            'status' => 'success',
                            'message' => I18n::translate('hksagentur.onoffice.dialogs.clearCache.success'),
                        ];
                    } else {
                        return [
                            'status' => 'error',
                            'message' => I18n::translate('hksagentur.onoffice.dialogs.clearCache.error'),
                        ];
                    }
                },
            ],
        ],
    ],
];
