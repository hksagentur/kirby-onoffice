<?php

use Kirby\Cms\Site;

return [
    'properties' => function (Site $site) {
        return $site->index()->template('onoffice-property');
    },
];
