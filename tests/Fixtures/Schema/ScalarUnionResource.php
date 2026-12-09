<?php

declare(strict_types=1);

namespace GianTiaga\SpiralOpenApi\Tests\Fixtures\Schema;

final readonly class ScalarUnionResource
{
    /** @param string|int|bool|list<int>|null $value */
    public function __construct(
        public string|int|bool|array|null $value,
        public string|null $optionalLabel = null,
    ) {}
}
