<?php

use Kirby\Cms\App;
use Kirby\Http\Response;

return fn (App $kirby) => [
    [
        'pattern' => 'onoffice/property/(:num)/file/(:num).(:alphanum)',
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

            // Check the ID against the cached list first, so unknown IDs
            // don't each cost a request to onOffice and a cache entry.
            $document = $page->documents()->findBy('onOfficeId', $fileId);

            if (! $document) {
                return false;
            }

            /** @var \Hks\OnOffice\Data\PropertyFile|null $file */
            $file = $page->fetchFiles(['file' => $document->onOfficeId()])
                ->published()
                ->findBy('id', $document->onOfficeId());

            if (! $file) {
                return false;
            }

            return $file->toResponse();
        },
    ],
];
