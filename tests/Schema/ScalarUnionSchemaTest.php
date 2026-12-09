<?php

declare(strict_types=1);

namespace GianTiaga\SpiralOpenApi\Tests\Schema;

use GianTiaga\SpiralOpenApi\Model\SourceFile;
use GianTiaga\SpiralOpenApi\Parser\PhpAstParser;
use GianTiaga\SpiralOpenApi\Schema\NullableSchema;
use GianTiaga\SpiralOpenApi\Schema\SchemaBuilder;
use GianTiaga\SpiralOpenApi\Schema\SchemaRegistry;
use PHPUnit\Framework\TestCase;

final class ScalarUnionSchemaTest extends TestCase
{
    public function testScalarUnionIncludesEachBranchAndTypedArrayItems(): void
    {
        [$fixture] = (new PhpAstParser())->parse(
            sourceFiles: [new SourceFile(path: __DIR__ . '/../Fixtures/Schema/ScalarUnionResource.php')],
            apiNamespace: 'GianTiaga\\SpiralOpenApi\\Tests\\Fixtures',
        );
        $builder = new SchemaBuilder(
            classesByName: [],
            classesByShortName: [],
            schemaRegistry: new SchemaRegistry(),
            nullableSchema: new NullableSchema(openApiVersion: '3.1.0'),
        );

        self::assertTrue($fixture->properties[0]->isRequired());
        self::assertFalse($fixture->properties[1]->isRequired());
        self::assertSame(
            ['oneOf' => [
                ['anyOf' => [
                    ['type' => 'string'],
                    ['type' => 'integer'],
                    ['type' => 'boolean'],
                    ['type' => 'array', 'items' => ['type' => 'integer']],
                ]],
                ['type' => 'null'],
            ]],
            $builder->schemaForProperty($fixture->properties[0]),
        );
    }
}
