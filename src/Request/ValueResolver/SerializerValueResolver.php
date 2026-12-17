<?php

declare(strict_types=1);

namespace AnzuSystems\SerializerBundle\Request\ValueResolver;

use AnzuSystems\SerializerBundle\Attributes\SerializeParam;
use AnzuSystems\SerializerBundle\Exception\SerializerException;
use AnzuSystems\SerializerBundle\Serializer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

final class SerializerValueResolver implements ValueResolverInterface
{
    public function __construct(
        private readonly Serializer $serializer
    ) {
    }

    /**
     * @return array{0?: iterable<int|string, object>|null|object}
     *
     * @throws SerializerException
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $attribute = $argument->getAttributesOfType(SerializeParam::class)[0] ?? null;
        if (false === ($attribute instanceof SerializeParam)) {
            return [];
        }

        if ($argument->isNullable() && false === $this->hasData($request)) {
            return [null];
        }

        /** @var class-string $class */
        $class = $argument->getType();
        $type = $attribute->type ?? $class;

        return [$this->getValue($request, $type)];
    }

    private function hasData(Request $request): bool
    {
        if ($request->isMethod(Request::METHOD_GET)) {
            return $request->query->count() > 0;
        }

        return false === empty($request->getContent());
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $type
     *
     * @return T
     *
     * @throws SerializerException
     */
    private function getValue(Request $request, string $type): object
    {
        if ($request->isMethod(Request::METHOD_GET)) {
            return $this->serializer->fromArray($request->query->all(), $type);
        }
        $content = (string) $request->getContent();
        if (empty($content)) {
            return new $type();
        }

        return $this->serializer->deserialize($content, $type);
    }
}
