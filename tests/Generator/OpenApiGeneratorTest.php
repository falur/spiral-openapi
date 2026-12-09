<?php

declare (strict_types=1);

namespace GianTiaga\SpiralOpenApi\Tests\Generator;

use PHPUnit\Framework\TestCase;
use Spiral\Translator\TranslatorInterface;
use Symfony\Component\Yaml\Yaml;
use GianTiaga\SpiralOpenApi\Config\BearerSecurityConfig;
use GianTiaga\SpiralOpenApi\Config\OpenApiGeneratorConfig;
use GianTiaga\SpiralOpenApi\Config\ResponseWrapperMapping;
use GianTiaga\SpiralOpenApi\Exception\OpenApiConfigurationException;
use GianTiaga\SpiralOpenApi\Exception\OpenApiGenerationException;
use GianTiaga\SpiralOpenApi\OpenApiGenerator;
use GianTiaga\SpiralOpenApi\Response\CollectionResponse;
use GianTiaga\SpiralOpenApi\Response\DataResponse;
use GianTiaga\SpiralOpenApi\Response\EmptySuccessResponse;
use GianTiaga\SpiralOpenApi\Response\ErrorResponse;
use GianTiaga\SpiralOpenApi\Response\PaginationResponse;
use GianTiaga\SpiralOpenApi\Tests\Support\FakeTranslator;
use GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Security\Api\V1\Attribute\BearerAccess;
use GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Security\Api\V1\Attribute\PublicAccess;

final class OpenApiGeneratorTest extends TestCase
{
    public function testGeneratorRequiresTranslator(): void
    {
        $constructor = (new \ReflectionClass(OpenApiGenerator::class))->getConstructor();
        self::assertNotNull($constructor);
        $parameter = $constructor->getParameters()[0] ?? null;
        self::assertNotNull($parameter);
        self::assertSame('translator', $parameter->getName());
        self::assertFalse($parameter->isOptional());
        $type = $parameter->getType();
        self::assertInstanceOf(\ReflectionNamedType::class, $type);
        self::assertSame(TranslatorInterface::class, $type->getName());
    }
    public function testFixtureProjectGeneratesOpenApiYaml(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture.yml';
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate($this->generatorConfig(outputFile: $outputFile));
        self::assertSame(4, $result->operationCount);
        self::assertFileExists($outputFile);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $this->assertGeneratedSpec(spec: new OpenApiSpecNode(value: $spec), successDescription: 'Successful response.', errorDescription: 'API error.');
    }
    public function testFixtureProjectGeneratesRussianResponseDescriptions(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-ru.yml';
        $result = (new OpenApiGenerator(translator: new FakeTranslator(locale: 'ru', messages: ['gian_tiaga.spiral_openapi.successful_response' => 'Успешный ответ.', 'gian_tiaga.spiral_openapi.api_error' => 'Ошибка API.'])))->generate($this->generatorConfig(outputFile: $outputFile));
        self::assertSame(4, $result->operationCount);
        self::assertFileExists($outputFile);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $this->assertGeneratedSpec(spec: new OpenApiSpecNode(value: $spec), successDescription: 'Успешный ответ.', errorDescription: 'Ошибка API.');
    }
    public function testEmptyTagFailsGeneration(): void
    {
        $this->expectException(OpenApiGenerationException::class);
        $this->expectExceptionMessage('Тег операции GianTiaga\\SpiralOpenApi\\Tests\\Fixtures\\Endpoint\\EmptyTag\\Api\\V1\\Controller\\EmptyTagController::show пуст.');
        (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/EmptyTag/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\EmptyTag\Api\V1', routePrefix: '/api/v1', outputFile: __DIR__ . '/../../runtime/openapi-empty-tag.yml', title: 'Fixture API', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
    }
    public function testConfigurationExceptionStaysRussianWithEnglishLocale(): void
    {
        $this->expectException(OpenApiConfigurationException::class);
        $this->expectExceptionMessage('Не указан ни один каталог исходного кода API.');
        (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Api\V1', routePrefix: '/api/v1', outputFile: __DIR__ . '/../../runtime/openapi-invalid.yml', title: 'Fixture API', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
    }
    public function testFixtureProjectGeneratesOpenApi30NullableForms(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-30.yml';
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate($this->generatorConfig(outputFile: $outputFile, openApiVersion: '3.0.3'));
        self::assertSame(4, $result->operationCount);
        self::assertFileExists($outputFile);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $specNode = new OpenApiSpecNode(value: $spec);
        self::assertSame('3.0.3', $specNode->value(key: 'openapi'));
        $schemas = $specNode->child(key: 'components')->child(key: 'schemas');
        self::assertTrue($schemas->has(key: 'UserResource'));
        $this->assertUserResourceNullableSchemaForOpenApi30(schemas: $schemas);
    }
    public function testEmptySuccessResponseGeneratesNoContentOperation(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-no-content.yml';
        // Метод без @return-дженерика не должен бросать OpenApiGenerationException: ветка 204 перехватывает его раньше.
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/NoContent/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\NoContent\Api\V1', routePrefix: '/api/v1', outputFile: $outputFile, title: 'Fixture API', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
        self::assertSame(1, $result->operationCount);
        self::assertFileExists($outputFile);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $specNode = new OpenApiSpecNode(value: $spec);
        $operation = $specNode->child(key: 'paths')->child(key: '/commands/run')->child(key: 'post');
        self::assertSame('api_v1_commands_run', $operation->value(key: 'operationId'));
        $responses = $operation->child(key: 'responses');
        self::assertTrue($responses->has(key: 204));
        self::assertFalse($responses->has(key: 200));
        $noContentResponse = $responses->child(key: 204);
        self::assertSame('Successful response.', $noContentResponse->value(key: 'description'));
        self::assertFalse($noContentResponse->has(key: 'content'));
        $schemas = $specNode->child(key: 'components')->child(key: 'schemas');
        self::assertFalse($schemas->has(key: 'EmptySuccessResponse'));
    }
    public function testAdditionalResponseCodeIsDeclaredWithOwnSchema(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-additional-response.yml';
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/AdditionalResponse/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\AdditionalResponse\Api\V1', routePrefix: '/api/v1', outputFile: $outputFile, title: 'Fixture API', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
        self::assertSame(2, $result->operationCount);
        self::assertFileExists($outputFile);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $specNode = new OpenApiSpecNode(value: $spec);
        $responses = $specNode->child(key: 'paths')->child(key: '/readiness')->child(key: 'get')->child(key: 'responses');
        // Успешный ответ из @return остаётся на месте, дополнительный код добавляется рядом с ним.
        self::assertTrue($responses->has(key: 200));
        self::assertTrue($responses->has(key: 503));
        self::assertTrue($responses->has(key: 'default'));
        $unavailableResponse = $responses->child(key: 503);
        self::assertSame('Service is not ready.', $unavailableResponse->value(key: 'description'));
        // Тело дополнительного ответа описано схемой компонентов, операция только ссылается на неё.
        self::assertSame(
            '#/components/schemas/ReadinessResourceDataResponse',
            $unavailableResponse->child(key: 'content')->child(key: 'application/json')->child(key: 'schema')->value(key: '$ref'),
        );
        // Схема тела дополнительного ответа попадает в компоненты вместе со своим enum.
        $schemas = $specNode->child(key: 'components')->child(key: 'schemas');
        $unavailableSchema = $schemas->child(key: 'ReadinessResourceDataResponse');
        self::assertSame('object', $unavailableSchema->value(key: 'type'));
        self::assertSame(['data'], $unavailableSchema->value(key: 'required'));
        self::assertSame(['$ref' => '#/components/schemas/ReadinessResource'], $unavailableSchema->child(key: 'properties')->value(key: 'data'));
        self::assertTrue($schemas->has(key: 'ReadinessResource'));
        self::assertTrue($schemas->has(key: 'ReadinessStatus'));
        // Без описания в атрибуте берётся перевод пакета, а не описание успешного ответа.
        $strictResponses = $specNode->child(key: 'paths')->child(key: '/readiness/strict')->child(key: 'get')->child(key: 'responses');
        self::assertSame('Additional response.', $strictResponses->child(key: 503)->value(key: 'description'));
        self::assertSame('Successful response.', $strictResponses->child(key: 200)->value(key: 'description'));
    }
    public function testRoutePathParameterIsNormalizedToOpenApiForm(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-path-param.yml';
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/PathParam/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\PathParam\Api\V1', routePrefix: '/api/v1', outputFile: $outputFile, title: 'Fixture API', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
        self::assertSame(1, $result->operationCount);
        self::assertFileExists($outputFile);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $specNode = new OpenApiSpecNode(value: $spec);
        $paths = $specNode->child(key: 'paths');
        // Spiral <sessionId> нормализуется в OpenApiForm {sessionId}; старая форма отсутствует.
        self::assertTrue($paths->has(key: '/sessions/{sessionId}'));
        self::assertFalse($paths->has(key: '/sessions/<sessionId>'));
        $operation = $paths->child(key: '/sessions/{sessionId}')->child(key: 'delete');
        $firstParameter = $operation->child(key: 'parameters')->child(key: 0);
        self::assertSame('sessionId', $firstParameter->value(key: 'name'));
        self::assertSame('path', $firstParameter->value(key: 'in'));
        self::assertTrue($firstParameter->value(key: 'required'));
    }
    public function testTypedContractMetadataDescribesStatusErrorsAndInputConstraints(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-contract-metadata.yml';
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/ContractMetadata/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\ContractMetadata\Api\V1', routePrefix: '/api/v1', outputFile: $outputFile, title: 'Fixture API', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
        self::assertSame(1, $result->operationCount);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $specNode = new OpenApiSpecNode(value: $spec);
        $operation = $specNode->child(key: 'paths')->child(key: '/roles/{roleSlug}')->child(key: 'post');
        $responses = $operation->child(key: 'responses');
        self::assertTrue($responses->has(key: 201));
        self::assertFalse($responses->has(key: 200));
        self::assertTrue($responses->has(key: 401));
        self::assertTrue($responses->has(key: 409));
        self::assertTrue($responses->has(key: 422));
        $pathParameter = $operation->child(key: 'parameters')->child(key: 0);
        self::assertSame('roleSlug', $pathParameter->value(key: 'name'));
        self::assertSame('path', $pathParameter->value(key: 'in'));
        self::assertTrue($pathParameter->value(key: 'required'));
        self::assertSame('^[a-z0-9-]+$', $pathParameter->child(key: 'schema')->value(key: 'pattern'));
        self::assertSame(64, $pathParameter->child(key: 'schema')->value(key: 'maxLength'));
        $cursorParameter = $operation->child(key: 'parameters')->child(key: 1);
        self::assertSame('uuid', $cursorParameter->child(key: 'schema')->value(key: 'format'));
        self::assertSame('uuid-v7', $cursorParameter->child(key: 'schema')->value(key: 'pattern'));
        $limitSchema = $operation->child(key: 'parameters')->child(key: 2)->child(key: 'schema');
        self::assertSame(1, $limitSchema->value(key: 'minimum'));
        self::assertSame(100, $limitSchema->value(key: 'maximum'));
        self::assertSame(50, $limitSchema->value(key: 'default'));
        // Тело запроса описано схемой компонентов с именем Filter операции, операция ссылается на неё.
        self::assertSame(
            '#/components/schemas/RoleFilter',
            $operation->child(key: 'requestBody')->child(key: 'content')->child(key: 'application/json')->child(key: 'schema')->value(key: '$ref'),
        );
        $bodySchema = $specNode->child(key: 'components')->child(key: 'schemas')->child(key: 'RoleFilter');
        self::assertSame(['permissions'], $bodySchema->value(key: 'required'));
        self::assertSame(
            [['required' => ['email']], ['required' => ['name']]],
            $bodySchema->value(key: 'anyOf'),
        );
        self::assertFalse($bodySchema->value(key: 'additionalProperties'));
        $bodyProperties = $bodySchema->child(key: 'properties');
        $permissions = $bodyProperties->child(key: 'permissions');
        $permissionItems = $permissions->child(key: 'items');
        self::assertTrue($permissions->value(key: 'uniqueItems'));
        self::assertSame('#/components/schemas/RolePermission', $permissionItems->value(key: '$ref'));
        self::assertSame('^[a-z]+$', $permissionItems->value(key: 'pattern'));
        self::assertSame(1, $permissionItems->value(key: 'minLength'));
        self::assertSame(32, $permissionItems->value(key: 'maxLength'));
        $email = $bodyProperties->child(key: 'email');
        self::assertSame('string', $email->value(key: 'type'));
        self::assertSame('email', $email->value(key: 'format'));
        self::assertSame(1, $email->value(key: 'minLength'));
        self::assertFalse($email->has(key: 'nullable'));
        self::assertSame(
            1,
            $specNode
                ->child(key: 'components')
                ->child(key: 'schemas')
                ->child(key: 'RoleResource')
                ->child(key: 'properties')
                ->child(key: 'slug')
                ->value(key: 'minLength'),
        );
    }
    public function testFileFieldGeneratesMultipartRequestBody(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-multipart.yml';
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/Multipart/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Multipart\Api\V1', routePrefix: '/api/v1', outputFile: $outputFile, title: 'Fixture API', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
        self::assertSame(2, $result->operationCount);
        self::assertFileExists($outputFile);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $specNode = new OpenApiSpecNode(value: $spec);
        $uploadOperation = $specNode->child(key: 'paths')->child(key: '/documents')->child(key: 'post');
        self::assertSame(
            [
                ['name' => 'limit', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'default' => 20]],
                ['name' => 'X-Trace', 'in' => 'header', 'required' => false, 'schema' => ['type' => ['string', 'null']]],
            ],
            $uploadOperation->value(key: 'parameters'),
        );
        $uploadRequestBody = $uploadOperation->child(key: 'requestBody');
        // Операция с полем файла объявляет форму, а не JSON: файл в application/json не передаётся.
        $uploadContent = $uploadRequestBody->child(key: 'content');
        self::assertTrue($uploadContent->has(key: 'multipart/form-data'));
        self::assertFalse($uploadContent->has(key: 'application/json'));
        self::assertTrue($uploadRequestBody->value(key: 'required'));
        // Тело формы описано схемой компонентов по имени Filter, как и тело JSON.
        self::assertSame(
            '#/components/schemas/DocumentUploadFilterDocumentUploadContextFilter',
            $uploadContent->child(key: 'multipart/form-data')->child(key: 'schema')->value(key: '$ref'),
        );
        $uploadSchema = $specNode->child(key: 'components')->child(key: 'schemas')->child(key: 'DocumentUploadFilterDocumentUploadContextFilter');
        $uploadProperties = $uploadSchema->child(key: 'properties');
        // Поле файла — двоичная строка, соседние поля того же Filter остаются обычными полями формы.
        self::assertSame(['type' => 'string', 'format' => 'binary'], $uploadProperties->value(key: 'file'));
        self::assertSame('string', $uploadProperties->child(key: 'clientId')->value(key: 'type'));
        self::assertSame('uuid', $uploadProperties->child(key: 'clientId')->value(key: 'format'));
        $uploadRequired = $uploadSchema->value(key: 'required');
        self::assertSame(['clientId', 'file'], $uploadRequired);
        // Операция без поля файла собирается по-прежнему как application/json.
        $renameContent = $specNode->child(key: 'paths')->child(key: '/documents/{documentId}')->child(key: 'patch')->child(key: 'requestBody')->child(key: 'content');
        self::assertTrue($renameContent->has(key: 'application/json'));
        self::assertFalse($renameContent->has(key: 'multipart/form-data'));
    }
    public function testConfigurableAccessAttributesGenerateBearerSecurity(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-security.yml';
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate(
            new OpenApiGeneratorConfig(
                projectRoot: __DIR__ . '/../..',
                sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/Security/Api/V1'],
                apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Security\Api\V1',
                routePrefix: '/api/v1',
                outputFile: $outputFile,
                title: 'Fixture API',
                version: '1.0.0',
                responseWrapperMapping: new ResponseWrapperMapping(
                    dataResponseClass: DataResponse::class,
                    collectionResponseClass: CollectionResponse::class,
                    paginationResponseClass: PaginationResponse::class,
                    errorResponseClass: ErrorResponse::class,
                    emptyResponseClass: EmptySuccessResponse::class,
                ),
                bearerSecurity: new BearerSecurityConfig(
                    schemeName: 'bearerAuth',
                    publicAccessAttributeClasses: [PublicAccess::class],
                    protectedAccessAttributeClasses: [BearerAccess::class],
                ),
            ),
        );

        self::assertSame(2, $result->operationCount);
        $spec = Yaml::parseFile($outputFile);
        self::assertIsArray($spec);
        $specNode = new OpenApiSpecNode(value: $spec);
        self::assertSame(
            ['type' => 'http', 'scheme' => 'bearer'],
            $specNode
                ->child(key: 'components')
                ->child(key: 'securitySchemes')
                ->value(key: 'bearerAuth'),
        );
        self::assertSame(
            [],
            $specNode->child(key: 'paths')->child(key: '/public')->child(key: 'get')->value(key: 'security'),
        );
        self::assertSame(
            [['bearerAuth' => []]],
            $specNode->child(key: 'paths')->child(key: '/protected')->child(key: 'get')->value(key: 'security'),
        );
        $rawSchema = \file_get_contents($outputFile);
        self::assertIsString($rawSchema);
        self::assertStringContainsString('security: []', $rawSchema);
    }
    public function testGeneratorResolvesGlobSourcePaths(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-fixture-glob.yml';
        $result = (new OpenApiGenerator(translator: self::englishTranslator()))->generate($this->generatorConfig(outputFile: $outputFile, sourcePaths: [__DIR__ . '/../Fixtures/*/Api/V1']));
        self::assertSame(4, $result->operationCount);
        self::assertFileExists($outputFile);
    }
    public function testConfigurationExceptionWhenGlobMatchesNoDirectory(): void
    {
        $this->expectException(OpenApiConfigurationException::class);
        $this->expectExceptionMessage('Каталог исходного кода API не найден');
        (new OpenApiGenerator(translator: self::englishTranslator()))->generate($this->generatorConfig(outputFile: __DIR__ . '/../../runtime/openapi-glob-missing.yml', sourcePaths: [__DIR__ . '/../Fixtures/*/Missing/Endpoint']));
    }
    public function testEmptyResponseHeaderFailsGeneration(): void
    {
        $this->expectException(OpenApiGenerationException::class);
        $this->expectExceptionMessage('Заголовок ответа требует непустой аргумент name.');
        (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/EmptyResponseHeader/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\EmptyResponseHeader\Api\V1', routePrefix: '/api/v1', outputFile: __DIR__ . '/../../runtime/openapi-EmptyResponseHeader.yml', title: 'Headers', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
    }
    public function testDuplicateResponseHeaderFailsGeneration(): void
    {
        $this->expectException(OpenApiGenerationException::class);
        $this->expectExceptionMessage('Заголовок ответа x-trace для кода 204 объявлен у операции');
        (new OpenApiGenerator(translator: self::englishTranslator()))->generate(new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/DuplicateResponseHeader/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\DuplicateResponseHeader\Api\V1', routePrefix: '/api/v1', outputFile: __DIR__ . '/../../runtime/openapi-DuplicateResponseHeader.yml', title: 'Headers', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class)));
    }
    public function testRequestAndResponseHeadersAreDeclaredAndRegenerate(): void
    {
        $outputFile = __DIR__ . '/../../runtime/openapi-headers.yml';
        $config = new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: [__DIR__ . '/../Fixtures/Endpoint/Headers/Api/V1'], apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Headers\Api\V1', routePrefix: '/api/v1', outputFile: $outputFile, title: 'Headers', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class));
        $generator = new OpenApiGenerator(translator: self::englishTranslator());
        $generator->generate($config);
        $first = \file_get_contents($outputFile);
        $generator->generate($config);
        self::assertSame($first, \file_get_contents($outputFile));
        $operation = (new OpenApiSpecNode(Yaml::parseFile($outputFile)))->child(key: 'paths')->child(key: '/placement')->child(key: 'post');
        $parameters = $operation->child(key: 'parameters');
        $required = $parameters->child(key: 0);
        self::assertSame('Idempotency-Key', $required->value(key: 'name'));
        self::assertSame('header', $required->value(key: 'in'));
        self::assertTrue($required->value(key: 'required'));
        self::assertSame('uuid', $required->child(key: 'schema')->value(key: 'format'));
        self::assertFalse($parameters->child(key: 1)->value(key: 'required'));
        self::assertFalse($operation->has(key: 'requestBody'));
        $responses = $operation->child(key: 'responses');
        self::assertSame(['true'], $responses->child(key: 201)->child(key: 'headers')->child(key: 'Idempotent-Replayed')->child(key: 'schema')->value(key: 'enum'));
        self::assertSame(['1'], $responses->child(key: 409)->child(key: 'headers')->child(key: 'Retry-After')->child(key: 'schema')->value(key: 'enum'));
    }
    /**
     * @param list<string> $sourcePaths
     */
    private function generatorConfig(string $outputFile, array $sourcePaths = [__DIR__ . '/../Fixtures/Endpoint/Api/V1'], string $openApiVersion = '3.1.0'): OpenApiGeneratorConfig
    {
        return new OpenApiGeneratorConfig(projectRoot: __DIR__ . '/../..', sourcePaths: $sourcePaths, apiNamespace: 'GianTiaga\SpiralOpenApi\Tests\Fixtures\Endpoint\Api\V1', routePrefix: '/api/v1', outputFile: $outputFile, title: 'Fixture API', version: '1.0.0', responseWrapperMapping: new ResponseWrapperMapping(dataResponseClass: DataResponse::class, collectionResponseClass: CollectionResponse::class, paginationResponseClass: PaginationResponse::class, errorResponseClass: ErrorResponse::class, emptyResponseClass: EmptySuccessResponse::class), openApiVersion: $openApiVersion);
    }
    private static function englishTranslator(): FakeTranslator
    {
        return new FakeTranslator(locale: 'en', messages: ['gian_tiaga.spiral_openapi.successful_response' => 'Successful response.', 'gian_tiaga.spiral_openapi.api_error' => 'API error.', 'gian_tiaga.spiral_openapi.additional_response' => 'Additional response.']);
    }
    private function assertGeneratedSpec(OpenApiSpecNode $spec, string $successDescription, string $errorDescription): void
    {
        self::assertSame('3.1.0', $spec->value(key: 'openapi'));
        $servers = $spec->child(key: 'servers');
        $firstServer = $servers->child(key: 0);
        $paths = $spec->child(key: 'paths');
        $healthPath = $paths->child(key: '/health');
        $healthGet = $healthPath->child(key: 'get');
        $usersPath = $paths->child(key: '/users');
        $usersGet = $usersPath->child(key: 'get');
        $usersParameters = $usersGet->child(key: 'parameters');
        $firstUsersParameter = $usersParameters->child(key: 0);
        $openApiExportPath = $paths->child(key: '/export/openapi.yml');
        $openApiExportGet = $openApiExportPath->child(key: 'get');
        $reportExportPath = $paths->child(key: '/export/report.pdf');
        $reportExportGet = $reportExportPath->child(key: 'get');
        $components = $spec->child(key: 'components');
        $schemas = $components->child(key: 'schemas');
        self::assertSame('/api/v1', $firstServer->value(key: 'url'));
        self::assertSame('health', $healthGet->value(key: 'operationId'));
        self::assertSame(['System'], $healthGet->value(key: 'tags'));
        // Тег остаётся объявлением операции: маршрут без атрибута не получает пустой ключ tags,
        // который OpenAPI трактовал бы как объявленную группу без имени.
        self::assertFalse($usersGet->has(key: 'tags'));
        self::assertSame('api_v1_users_search', $usersGet->value(key: 'operationId'));
        self::assertSame('query', $firstUsersParameter->value(key: 'name'));
        // Отбор по списку значений называется со скобками: PHP собирает массив только у такого
        // имени, а имя без них он схлопнул бы до последнего названного значения.
        self::assertSame('limit', $usersParameters->child(key: 1)->value(key: 'name'));
        self::assertSame('status[]', $usersParameters->child(key: 2)->value(key: 'name'));
        $this->assertStandardResponseDescriptions(operation: $healthGet, successDescription: $successDescription, errorDescription: $errorDescription);
        $this->assertStandardResponseDescriptions(operation: $usersGet, successDescription: $successDescription, errorDescription: $errorDescription);
        $this->assertStandardResponseDescriptions(operation: $openApiExportGet, successDescription: $successDescription, errorDescription: $errorDescription);
        $this->assertStandardResponseDescriptions(operation: $reportExportGet, successDescription: $successDescription, errorDescription: $errorDescription);
        $this->assertFileContentResponse(operation: $openApiExportGet);
        $this->assertFileResponse(operation: $reportExportGet);
        self::assertTrue($schemas->has(key: 'HealthResource'));
        self::assertTrue($schemas->has(key: 'UserResource'));
        self::assertTrue($schemas->has(key: 'ErrorResponse'));
        $this->assertErrorResponseDescribesValidationErrors($schemas);
        $this->assertSuccessResponseReferencesComponentSchema(operation: $healthGet, schemaName: 'HealthResourceDataResponse', schemas: $schemas);
        $this->assertSuccessResponseReferencesComponentSchema(operation: $usersGet, schemaName: 'UserResourceCollectionResponse', schemas: $schemas);
        self::assertSame(
            ['$ref' => '#/components/schemas/HealthResource'],
            $schemas->child(key: 'HealthResourceDataResponse')->child(key: 'properties')->value(key: 'data'),
        );
        self::assertSame(
            ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/UserResource']],
            $schemas->child(key: 'UserResourceCollectionResponse')->child(key: 'properties')->value(key: 'data'),
        );
        self::assertFalse($paths->has(key: '/internal-docs'));
        // Маршрут живости объявляет HEAD рядом с GET: отдельной операцией HEAD не описывается,
        // иначе схема получила бы две операции с одним operationId.
        self::assertFalse($healthPath->has(key: 'head'));
        $this->assertUserResourceNullableSchema(schemas: $schemas);
    }
    /**
     * Ответ об ошибке несёт разбор по полям, и схема обязана его описывать: иначе клиент видит у
     * 422 только общий текст, а `errors` разбирает наугад.
     */
    private function assertErrorResponseDescribesValidationErrors(OpenApiSpecNode $schemas): void
    {
        $properties = $schemas->child(key: 'ErrorResponse')->child(key: 'properties');
        self::assertTrue($properties->has(key: 'errors'));
        self::assertSame(
            ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['field' => ['type' => 'string'], 'messages' => ['type' => 'array', 'items' => ['type' => 'string']]], 'required' => ['field', 'messages']]],
            $properties->value(key: 'errors'),
        );
        // Разбор по полям приходит не у каждой ошибки, поэтому обязателен только общий текст.
        self::assertSame(['message'], $schemas->child(key: 'ErrorResponse')->value(key: 'required'));
    }
    private function assertUserResourceNullableSchema(OpenApiSpecNode $schemas): void
    {
        $userResource = $schemas->child(key: 'UserResource');
        $properties = $userResource->child(key: 'properties');
        $nickname = $properties->child(key: 'nickname');
        $health = $properties->child(key: 'health');
        $tags = $properties->child(key: 'tags');
        // OpenAPI 3.1 выражает обнуляемость через тип-объединение и oneOf, ключ nullable удалён из стандарта.
        self::assertFalse($nickname->has(key: 'nullable'));
        self::assertFalse($health->has(key: 'nullable'));
        self::assertFalse($tags->has(key: 'nullable'));
        // Скаляр: type: [string, null].
        self::assertSame(['string', 'null'], $nickname->value(key: 'type'));
        // Список: type: [array, null] с сохранённым items.
        self::assertSame(['array', 'null'], $tags->value(key: 'type'));
        self::assertSame(['type' => 'string'], $tags->value(key: 'items'));
        // Список объектов из promoted-параметра конструктора (@param list<HealthResource>):
        // items ссылается на схему объекта через $ref, а не на { type: string }.
        $healthChecks = $properties->child(key: 'healthChecks');
        self::assertSame('array', $healthChecks->value(key: 'type'));
        self::assertSame(['$ref' => '#/components/schemas/HealthResource'], $healthChecks->value(key: 'items'));
        // Ссылка: oneOf со ссылкой и {type: null}, без соседства nullable с $ref.
        self::assertFalse($health->has(key: 'type'));
        self::assertFalse($health->has(key: '$ref'));
        self::assertSame(
            [['$ref' => '#/components/schemas/HealthResource'], ['type' => 'null']],
            $health->value(key: 'oneOf'),
        );
        // Union enum-ов: свойство выражается через oneOf со ссылками на схему каждого enum-а,
        // а не схлопывается до первого типа. Обе enum-схемы попадают в компоненты.
        $primaryStatus = $properties->child(key: 'primaryStatus');
        self::assertFalse($primaryStatus->has(key: 'type'));
        self::assertFalse($primaryStatus->has(key: '$ref'));
        self::assertSame(
            [['$ref' => '#/components/schemas/HealthStatus'], ['$ref' => '#/components/schemas/AccountStatus']],
            $primaryStatus->value(key: 'oneOf'),
        );
        self::assertTrue($schemas->has(key: 'HealthStatus'));
        self::assertTrue($schemas->has(key: 'AccountStatus'));
        // Дата: DateTimeImmutable выражается как string/date-time, nullable — через тип-объединение 3.1.
        $createdAt = $properties->child(key: 'createdAt');
        self::assertSame('string', $createdAt->value(key: 'type'));
        self::assertSame('date-time', $createdAt->value(key: 'format'));
        $deletedAt = $properties->child(key: 'deletedAt');
        self::assertSame(['string', 'null'], $deletedAt->value(key: 'type'));
        self::assertSame('date-time', $deletedAt->value(key: 'format'));
        $required = $userResource->value(key: 'required');
        self::assertIsArray($required);
        self::assertContains('id', $required);
        self::assertContains('email', $required);
        self::assertContains('primaryStatus', $required);
        self::assertContains('createdAt', $required);
        self::assertNotContains('nickname', $required);
        self::assertNotContains('health', $required);
        self::assertContains('tags', $required);
        self::assertNotContains('deletedAt', $required);
    }
    private function assertUserResourceNullableSchemaForOpenApi30(OpenApiSpecNode $schemas): void
    {
        $userResource = $schemas->child(key: 'UserResource');
        $properties = $userResource->child(key: 'properties');
        $nickname = $properties->child(key: 'nickname');
        $health = $properties->child(key: 'health');
        $tags = $properties->child(key: 'tags');
        // OpenAPI 3.0 выражает обнуляемость ключом nullable: true, тип-объединение 3.1 не используется.
        self::assertSame('string', $nickname->value(key: 'type'));
        self::assertTrue($nickname->value(key: 'nullable'));
        // Список: type: array + nullable: true, items сохранены.
        self::assertSame('array', $tags->value(key: 'type'));
        self::assertTrue($tags->value(key: 'nullable'));
        self::assertSame(['type' => 'string'], $tags->value(key: 'items'));
        // Ссылка: $ref оборачивается в allOf, рядом с которым nullable: true не игнорируется.
        self::assertFalse($health->has(key: '$ref'));
        self::assertFalse($health->has(key: 'oneOf'));
        self::assertSame([['$ref' => '#/components/schemas/HealthResource']], $health->value(key: 'allOf'));
        self::assertTrue($health->value(key: 'nullable'));
        // Дата: string/date-time, обнуляемость 3.0 — ключом nullable: true.
        $createdAt = $properties->child(key: 'createdAt');
        self::assertSame('string', $createdAt->value(key: 'type'));
        self::assertSame('date-time', $createdAt->value(key: 'format'));
        $deletedAt = $properties->child(key: 'deletedAt');
        self::assertSame('string', $deletedAt->value(key: 'type'));
        self::assertSame('date-time', $deletedAt->value(key: 'format'));
        self::assertTrue($deletedAt->value(key: 'nullable'));
        $required = $userResource->value(key: 'required');
        self::assertIsArray($required);
        self::assertContains('id', $required);
        self::assertContains('email', $required);
        self::assertNotContains('nickname', $required);
        self::assertNotContains('health', $required);
        self::assertContains('tags', $required);
    }
    /**
     * Тело успешного ответа описано схемой компонентов, а операция только ссылается на неё:
     * форма обёртки лежит в одном месте и получает имя, пригодное для клиента API.
     */
    private function assertSuccessResponseReferencesComponentSchema(OpenApiSpecNode $operation, string $schemaName, OpenApiSpecNode $schemas): void
    {
        $schema = $operation->child(key: 'responses')->child(key: 200)->child(key: 'content')->child(key: 'application/json')->child(key: 'schema');
        self::assertSame(\sprintf('#/components/schemas/%s', $schemaName), $schema->value(key: '$ref'));
        self::assertFalse($schema->has(key: 'properties'));
        self::assertSame('object', $schemas->child(key: $schemaName)->value(key: 'type'));
    }
    private function assertStandardResponseDescriptions(OpenApiSpecNode $operation, string $successDescription, string $errorDescription): void
    {
        $responses = $operation->child(key: 'responses');
        $successResponse = $responses->child(key: 200);
        $errorResponse = $responses->child(key: 'default');
        self::assertSame($successDescription, $successResponse->value(key: 'description'));
        self::assertSame($errorDescription, $errorResponse->value(key: 'description'));
    }
    private function assertFileContentResponse(OpenApiSpecNode $operation): void
    {
        $responses = $operation->child(key: 'responses');
        $successResponse = $responses->child(key: 200);
        $content = $successResponse->child(key: 'content');
        $yamlContent = $content->child(key: 'application/yaml');
        $schema = $yamlContent->child(key: 'schema');
        self::assertSame('api_v1_export_openapi', $operation->value(key: 'operationId'));
        self::assertSame('string', $schema->value(key: 'type'));
        self::assertFalse($schema->has(key: 'format'));
    }
    private function assertFileResponse(OpenApiSpecNode $operation): void
    {
        $responses = $operation->child(key: 'responses');
        $successResponse = $responses->child(key: 200);
        $content = $successResponse->child(key: 'content');
        $pdfContent = $content->child(key: 'application/pdf');
        $schema = $pdfContent->child(key: 'schema');
        self::assertSame('api_v1_export_report', $operation->value(key: 'operationId'));
        self::assertSame('string', $schema->value(key: 'type'));
        self::assertSame('binary', $schema->value(key: 'format'));
    }
}

final readonly class OpenApiSpecNode
{
    public function __construct(private mixed $value) {}

    public function child(int|string $key): self
    {
        if (!\is_array($this->value) || !\array_key_exists(key: $key, array: $this->value) || !\is_array($this->value[$key])) {
            throw new \LogicException(message: 'OpenAPI-узел должен быть массивом.');
        }

        return new self(value: $this->value[$key]);
    }

    public function value(int|string $key): mixed
    {
        if (!\is_array($this->value) || !\array_key_exists(key: $key, array: $this->value)) {
            throw new \LogicException(message: 'OpenAPI-значение отсутствует.');
        }

        return $this->value[$key];
    }

    public function has(int|string $key): bool
    {
        return \is_array($this->value) && \array_key_exists(key: $key, array: $this->value);
    }
}
