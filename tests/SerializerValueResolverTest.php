<?php

declare(strict_types=1);

namespace AnzuSystems\SerializerBundle\Tests;

use AnzuSystems\SerializerBundle\Attributes\SerializeParam;
use AnzuSystems\SerializerBundle\Request\ValueResolver\SerializerValueResolver;
use AnzuSystems\SerializerBundle\Tests\Dto\QueryParamsDto;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

final class SerializerValueResolverTest extends AbstractTestCase
{
    private const string SEARCH = 'needle';

    /**
     * @param array<string, string> $query
     */
    #[DataProvider('resolveData')]
    public function testResolveReadsTheQueryOfGetAndTheBodyOfOtherMethods(
        string $method,
        array $query,
        string $content,
        bool $nullable,
        ?string $expectedSearch,
    ): void {
        $resolver = new SerializerValueResolver($this->serializer);
        $request = Request::create(uri: '/query-params/list', method: $method, parameters: $query, content: $content);
        $argument = new ArgumentMetadata(
            name: 'params',
            type: QueryParamsDto::class,
            isVariadic: false,
            hasDefaultValue: false,
            defaultValue: null,
            isNullable: $nullable,
            attributes: [new SerializeParam()],
        );

        [$value] = [...$resolver->resolve($request, $argument)];

        self::assertSame($expectedSearch, $value?->search);
    }

    public static function resolveData(): iterable
    {
        $body = json_encode(['search' => self::SEARCH], JSON_THROW_ON_ERROR);

        yield 'GET nullable without query' => [Request::METHOD_GET, [], '', true, null];
        yield 'GET nullable with query' => [Request::METHOD_GET, ['search' => self::SEARCH], '', true, self::SEARCH];
        yield 'GET without query' => [Request::METHOD_GET, [], '', false, ''];
        yield 'POST nullable without body' => [Request::METHOD_POST, [], '', true, null];
        yield 'POST nullable with body' => [Request::METHOD_POST, [], $body, true, self::SEARCH];
    }
}
