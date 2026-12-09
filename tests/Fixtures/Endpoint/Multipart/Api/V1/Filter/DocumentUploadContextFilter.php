<?php

declare(strict_types=1);

namespace GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Multipart\Api\V1\Filter;

use Spiral\Filters\Attribute\Input\Query;

final class DocumentUploadContextFilter extends DocumentInputFilter
{
    #[Query]
    public int $limit = 50;
}
