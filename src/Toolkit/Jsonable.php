<?php

namespace Hks\OnOffice\Toolkit;

interface Jsonable
{
    public function toJson(int $options = 0): string;
}
