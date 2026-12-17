<?php

declare(strict_types=1);

namespace AnzuSystems\SerializerBundle\OpenApi;

use AnzuSystems\SerializerBundle\Attributes\SerializeParam;
use Nelmio\ApiDocBundle\Describer\ModelRegistryAwareInterface;
use Nelmio\ApiDocBundle\Describer\ModelRegistryAwareTrait;
use Nelmio\ApiDocBundle\Model\Model;
use Nelmio\ApiDocBundle\RouteDescriber\RouteArgumentDescriber\RouteArgumentDescriberInterface;
use Nelmio\ApiDocBundle\RouteDescriber\RouteArgumentDescriber\SymfonyMapQueryStringDescriber;
use OpenApi\Annotations\Operation;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\TypeInfo\Type;

/**
 * Nelmio's MapQueryStringProcessor turns the registered model into query parameters, as it does for #[MapQueryString].
 */
final class SerializeParamDescriber implements RouteArgumentDescriberInterface, ModelRegistryAwareInterface
{
    use ModelRegistryAwareTrait;

    public function describe(ArgumentMetadata $argumentMetadata, Operation $operation): void
    {
        $attribute = $argumentMetadata->getAttributesOfType(SerializeParam::class)[0] ?? null;
        if (false === ($attribute instanceof SerializeParam) || Request::METHOD_GET !== strtoupper($operation->method)) {
            return;
        }

        /** @var class-string $type */
        $type = $attribute->type ?? $argumentMetadata->getType();
        $modelRef = $this->modelRegistry->register(new Model(Type::object($type)));

        $contexts = $operation->_context->{SymfonyMapQueryStringDescriber::CONTEXT_KEY} ?? [];
        $contexts[] = [
            SymfonyMapQueryStringDescriber::CONTEXT_ARGUMENT_METADATA => $argumentMetadata,
            SymfonyMapQueryStringDescriber::CONTEXT_MODEL_REF => $modelRef,
        ];
        // @phpstan-ignore property.notFound (OpenApi\Context holds dynamic properties)
        $operation->_context->{SymfonyMapQueryStringDescriber::CONTEXT_KEY} = $contexts;
    }
}
