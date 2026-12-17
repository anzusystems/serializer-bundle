<?php

declare(strict_types=1);

namespace AnzuSystems\SerializerBundle\Tests\TestApp\Controller;

use AnzuSystems\SerializerBundle\Attributes\SerializeParam;
use AnzuSystems\SerializerBundle\Tests\Dto\QueryParamsDto;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/query-params')]
final class QueryParamsController
{
    #[Route('/list', methods: [Request::METHOD_GET, Request::METHOD_POST])]
    public function list(#[SerializeParam] QueryParamsDto $params): JsonResponse
    {
        return new JsonResponse([$params->search]);
    }

    #[Route('/explicit', methods: [Request::METHOD_GET])]
    #[OA\QueryParameter(name: 'limit', description: 'Page size.', schema: new OA\Schema(type: 'integer', maximum: 100))]
    public function explicit(#[SerializeParam] QueryParamsDto $params): JsonResponse
    {
        return new JsonResponse([$params->search]);
    }
}
