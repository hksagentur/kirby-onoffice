<?php

use Hks\OnOffice\Cms\PropertyPage;
use Kirby\Cms\Pages;
use Kirby\Cms\Site;

return [
    /**
     * @return Pages<PropertyPage>
     */
    'onoffice/properties' => function (Site $site): Pages {
        try {
            return $site->index()->template('onoffice-properties')->children();
        } catch (Throwable $exception) {
            if ($site->kirby()->option('debug') === true) {
                throw $exception;
            }

            return new Pages();
        }
    },
];
