<?php

declare(strict_types=1);

namespace GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Multipart\Api\V1\Filter;

use GianTiaga\SpiralOpenApi\Attribute\OpenApiProperty;
use Spiral\Filters\Attribute\Input\Header;
use Spiral\Filters\Attribute\Input\Post;
use Spiral\Filters\Attribute\Input\Query;

abstract class DocumentInputFilter
{
    #[Post]
    #[OpenApiProperty(format: 'uuid')]
    public string $clientId;

    #[Query]
    public int $limit = 20;

    #[Header(key: 'X-Trace')]
    public string|null $trace = null;
}
