<?php

namespace Hks\OnOffice\Api;

use Hks\OnOffice\Api\Contracts\Action;
use Kirby\Toolkit\A;

readonly class Response
{
    public function __construct(
        protected array  $data,
        protected Action $action,
    ) {
    }

    public function isSuccessful(): bool
    {
        return ($this->data['status']['code'] ?? 0) === 200;
    }

    public function isError(): bool
    {
        return ! $this->isSuccessful();
    }

    public function total(): int
    {
        return $this->data['data']['meta']['cntabsolute'] ?? 0;
    }

    public function json(): array
    {
        return $this->data;
    }

    public function records(): array
    {
        return $this->data['data']['records'] ?? [];
    }

    public function record(): ?array
    {
        return A::first($this->records());
    }

    public function dto(): object
    {
        return $this->action->createFromResponse($this);
    }
}
