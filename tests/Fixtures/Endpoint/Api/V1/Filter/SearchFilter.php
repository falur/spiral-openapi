<?php

declare(strict_types=1);

namespace GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Api\V1\Filter;

use GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Api\V1\Enum\AccountStatus;
use Spiral\Filters\Attribute\Input\Query;

abstract class SearchFilter
{
    /** @var list<AccountStatus>|null */
    #[Query]
    public array|null $status = null;
}
