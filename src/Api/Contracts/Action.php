<?php

namespace Hks\OnOffice\Api\Contracts;

use Hks\OnOffice\Api\Response;

interface Action
{
    public function actionId(): string;
    public function resourceType(): string;

    public function parameters(): array;

    public function createFromResponse(Response $response): array|object;
}
