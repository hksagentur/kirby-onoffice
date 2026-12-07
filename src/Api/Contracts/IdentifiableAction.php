<?php

namespace Hks\OnOffice\Api\Contracts;

interface IdentifiableAction extends Action
{
    public function resourceId(): string;
    public function identifier(): string;
}
