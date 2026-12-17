<?php

declare(strict_types=1);

namespace AnzuSystems\SerializerBundle\Tests;

use Nelmio\ApiDocBundle\ApiDocGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use const JSON_THROW_ON_ERROR;

final class SerializeParamDescriberTest extends AbstractTestCase
{
    public function testGetActionHasOneQueryParameterPerDtoProperty(): void
    {
        $parameters = $this->getQueryParameters('/query-params/list', 'get');

        self::assertSame(['search', 'limit', 'status', 'from'], array_keys($parameters));
    }

    /**
     * @param array<string, mixed> $expectedSchema
     */
    #[DataProvider('parameterData')]
    public function testQueryParameterTakesTypeAndRequiredFromDto(string $name, bool $required, array $expectedSchema): void
    {
        $parameter = $this->getQueryParameters('/query-params/list', 'get')[$name];

        self::assertSame('query', $parameter['in']);
        self::assertSame($required, $parameter['required']);
        self::assertSame($expectedSchema, array_intersect_key($parameter['schema'], $expectedSchema));
    }

    public static function parameterData(): iterable
    {
        yield 'string, required by NotBlank' => ['search', true, ['type' => 'string']];
        yield 'int' => ['limit', false, ['type' => 'integer']];
        yield 'backed enum' => ['status', false, ['type' => 'string', 'enum' => ['first', 'second', 'third']]];
        yield 'date-time' => ['from', false, ['type' => 'string', 'format' => 'date-time, format: "Y-m-d\TH:i:s\Z"']];
    }

    public function testPostActionHasNoQueryParameters(): void
    {
        self::assertSame([], $this->getQueryParameters('/query-params/list', 'post'));
    }

    public function testExplicitQueryParameterWins(): void
    {
        $parameters = $this->getQueryParameters('/query-params/explicit', 'get');

        self::assertSame(['limit', 'search', 'status', 'from'], array_keys($parameters));
        self::assertSame('Page size.', $parameters['limit']['description']);
        self::assertSame(['type' => 'integer', 'maximum' => 100], $parameters['limit']['schema']);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getQueryParameters(string $path, string $method): array
    {
        /** @var ApiDocGenerator $generator */
        $generator = self::getContainer()->get('nelmio_api_doc.generator.default');
        $spec = json_decode($generator->generate()->toJson(), true, flags: JSON_THROW_ON_ERROR);

        return array_column($spec['paths'][$path][$method]['parameters'] ?? [], null, 'name');
    }
}
