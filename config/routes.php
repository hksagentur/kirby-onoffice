<?php

use Kirby\Cms\App;
use Kirby\Http\Response;

return fn (App $kirby) => match (true) {
    $kirby->option('hksagentur.onoffice.files') => [
        [
            'pattern' => 'onoffice/property/(:num)/file/(:num).(:alpha)',
            'method' => 'GET',
            'action' => function (string $propertyId, string $fileId) use ($kirby): Response|false {
                /** @var \Hks\OnOffice\Cms\PropertyPage|null $page */
                $page = $kirby->site()
                    ->index()
                    ->template('onoffice-property')
                    ->findBy('onOfficeId', $propertyId);

                if (! $page) {
                    return false;
                }

                /** @var \Hks\OnOffice\Data\PropertyFile|null $file */
                $file = $page->fetchFiles(['file' => $fileId])->first();

                if (! $file) {
                    return false;
                }

                return $file->toResponse();
            },
        ],
    ],
    default => [],
};
